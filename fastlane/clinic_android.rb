require 'json'
require 'fileutils'
require 'uri'
require 'open3'

# Runs only inside the disposable project checkout created by ClinicAppService.
# Signing credentials stay in the process environment and are never written to .env.
class ClinicAndroidBuild
  SIGNING_KEYS = %w[
    ANDROID_KEYSTORE_PATH ANDROID_KEYSTORE_FILE ANDROID_KEYSTORE_PASSWORD ANDROID_KEY_ALIAS ANDROID_KEY_PASSWORD
    MATCH_PASSWORD MATCH_GIT_BASIC_AUTHORIZATION MATCH_GIT_BEARER_AUTHORIZATION
    APP_STORE_CONNECT_API_KEY_ID APP_STORE_CONNECT_API_ISSUER_ID APP_STORE_CONNECT_API_KEY_PATH
    FASTLANE_PASSWORD FASTLANE_SESSION
  ].freeze
  ANDROID_SIGNING_KEYS = %w[ANDROID_KEYSTORE_FILE ANDROID_KEYSTORE_PASSWORD ANDROID_KEY_ALIAS ANDROID_KEY_PASSWORD].freeze

  def initialize(project_root:, environment:, runner:, version_checker: nil)
    @root = File.realpath(project_root)
    @env = environment
    @runner = runner
    @version_checker = version_checker || method(:installed_version)
  end

  def run(options)
    workspace = File.realpath(required_env('BUILD_WORKSPACE_DIR'))
    raise 'Build must use an isolated checkout.' unless same_path?(@root, File.join(workspace, 'project'))
    output_dir = File.realpath(options.fetch(:output_dir))
    raise 'Invalid build output directory.' unless same_path?(output_dir, File.join(workspace, 'outputs'))
    output_name = options.fetch(:output_name).to_s
    raise 'Invalid Android output name.' unless output_name.match?(/\A[A-Za-z0-9._-]+\.aab\z/) && File.basename(output_name) == output_name
    output_file = File.join(output_dir, output_name)
    raise 'Android output already exists.' if File.exist?(output_file) || File.symlink?(output_file)

    json_path = File.realpath(options.fetch(:clinic_json_path))
    raise 'Invalid clinic configuration path.' unless same_path?(json_path, File.join(workspace, 'clinic_config.json'))
    config = JSON.parse(File.binread(json_path))
    name = config.fetch('app_name').to_s
    app_id = config.fetch('android_package_name').to_s
    version = config.fetch('version').to_s
    slug = config.fetch('clinic_slug').to_s
    raise 'Invalid Android application name.' if name.empty? || name.length > 30 || name.match?(/[\x00-\x1f]/)
    raise 'Invalid Android package name.' unless app_id.match?(/\A[a-z][a-z0-9_]*(?:\.[a-z][a-z0-9_]*)+\z/)
    raise 'Invalid app version.' unless version.match?(/\A\d+\.\d+\.\d+(?:[-.][A-Za-z0-9]+)*\z/)
    raise 'Invalid clinic slug.' unless slug.match?(/\A[a-z0-9][a-z0-9-]*\z/i)
    # Google Play rejects any upload that reuses a versionCode, so each build must carry its own number.
    version_code = config['build_number']
    version_code = Integer(version_code, 10) if version_code.is_a?(String) && version_code.match?(/\A\d+\z/)
    raise 'Invalid Android build number.' unless version_code.is_a?(Integer) && version_code.between?(1, 2_100_000_000)
    raise 'The clinic app is not configured as white label.' unless config['app_mode'] == 'white_label'
    %w[ANDROID_KEYSTORE_PASSWORD ANDROID_KEY_ALIAS ANDROID_KEY_PASSWORD].each { |key| required_env(key) }
    raise 'Invalid Android signing key alias.' unless @env['ANDROID_KEY_ALIAS'].match?(/\A[A-Za-z0-9][A-Za-z0-9._-]*\z/)
    keystore = @env['ANDROID_KEYSTORE_FILE']
    keystore = @env['ANDROID_KEYSTORE_PATH'] if !keystore || keystore.empty?
    raise 'Android signing keystore is missing.' unless keystore && File.file?(keystore) && File.readable?(keystore)
    keystore = File.realpath(keystore)
    origin = URI.parse(required_env('NATIVEPHP_ANDROID_TRUSTED_ORIGIN'))
    raise 'A public HTTPS backend origin is required.' unless origin.is_a?(URI::HTTPS) && origin.host && !origin.userinfo &&
      (origin.path.nil? || origin.path.empty? || origin.path == '/') && !origin.query && !origin.fragment &&
      !%w[localhost 127.0.0.1 ::1].include?(origin.host.downcase) && !origin.host.downcase.end_with?('.local', '.localhost')
    icon = checked_asset('CLINIC_ICON_PATH', workspace, 'clinic-icon.png')
    splash = checked_asset('CLINIC_SPLASH_PATH', workspace, 'clinic-splash.png')
    php_version = Gem::Version.new(@version_checker.call('php'))
    node_version = Gem::Version.new(@version_checker.call('node'))
    raise 'The build requires PHP 8.3 or newer, below PHP 9.' unless php_version >= Gem::Version.new('8.3') && php_version < Gem::Version.new('9')
    raise 'The build requires Node.js 24.22.3 or newer, below Node.js 25.' unless node_version >= Gem::Version.new('24.22.3') && node_version < Gem::Version.new('25')

    template = File.join(@root, '.env.example')
    env_file = File.join(@root, '.env')
    raise 'An isolated .env template is required.' unless File.file?(template) && !File.exist?(env_file) && !File.symlink?(env_file)
    settings = {
      'APP_NAME' => name, 'NATIVEPHP_APP_ID' => app_id, 'NATIVEPHP_APP_VERSION' => version,
      'NATIVEPHP_APP_VERSION_CODE' => version_code.to_s,
      'MOBILE_APP_MODE' => 'white_label', 'TENANCY_MODE' => 'dedicated', 'DEDICATED_CLINIC_SLUG' => slug,
      'NATIVEPHP_ANDROID_TRUSTED_ORIGIN' => origin.to_s.sub(%r{/$}, ''),
      'NATIVEPHP_ANDROID_ALLOW_LOCAL_PREVIEW' => 'false',
      # Artisan and Composer scripts must never connect to a live database while building.
      'DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => ':memory:', 'CACHE_STORE' => 'array',
      'SESSION_DRIVER' => 'array', 'QUEUE_CONNECTION' => 'sync', 'TENANCY_MULTI_DATABASE' => 'false'
    }
    content = File.read(template, encoding: 'UTF-8')
    settings.each do |key, value|
      # dotenv expands bare dollars in double-quoted values; retain the literal name.
      encoded = JSON.generate(value).gsub('$') { '\\$' }
      entry = "#{key}=#{encoded}"
      pattern = /^#{Regexp.escape(key)}=.*$/
      content = content.match?(pattern) ? content.gsub(pattern) { entry } : "#{content.rstrip}\n#{entry}\n"
    end
    File.open(env_file, File::WRONLY | File::CREAT | File::EXCL, 0600) { |file| file.write(content) }
    FileUtils.mkdir_p(File.join(@root, 'public'))
    FileUtils.cp(icon, File.join(@root, 'public', 'icon.png'))
    FileUtils.cp(splash, File.join(@root, 'public', 'splash.png'))
    settings.each { |key, value| @env[key] = value }
    @env['ANDROID_KEYSTORE_FILE'] = keystore

    signing = SIGNING_KEYS.to_h { |key| [key, @env[key]] }
    SIGNING_KEYS.each { |key| @env.delete(key) }
    artifact = File.join(@root, 'nativephp', 'android', 'app', 'build', 'outputs', 'bundle', 'release', 'app-release.aab')
    begin
      Dir.chdir(@root) do
        @runner.call('composer', 'install', '--no-dev', '--no-interaction', '--prefer-dist')
        @runner.call('php', 'artisan', 'key:generate', '--force', '--no-interaction')
        @runner.call('npm', 'ci', '--no-audit', '--no-fund')
        @runner.call('npm', 'run', 'build', '--', '--mode=android')
        @runner.call('php', 'artisan', 'native:install', 'android', '--no-interaction')
        php_library = File.join(@root, 'nativephp', 'android', 'app', 'src', 'main', 'staticLibs', 'arm64-v8a', 'libphp.a')
        raise 'NativePHP Android PHP binaries are missing; check the NativePHP download and try again.' unless File.file?(php_library) && File.size?(php_library)
        @runner.call('php', 'artisan', 'clinic-apps:prepare-android', '--no-interaction')
        android_dir = File.join(@root, 'nativephp', 'android')
        gradle = File.join(android_dir, Gem.win_platform? ? 'gradlew.bat' : 'gradlew')
        raise 'NativePHP Android Gradle wrapper is missing.' unless File.file?(gradle)
        FileUtils.chmod(0755, gradle) unless Gem.win_platform?
        Dir.chdir(android_dir) { @runner.call(gradle, 'bundleRelease', '--no-daemon') }
        raise 'NativePHP did not produce an Android bundle.' unless File.file?(artifact) && File.size?(artifact)
        ANDROID_SIGNING_KEYS.each { |key| @env[key] = signing[key] if signing[key] }
        @runner.call('jarsigner', '-keystore', keystore, '-storepass:env', 'ANDROID_KEYSTORE_PASSWORD',
                     '-keypass:env', 'ANDROID_KEY_PASSWORD', artifact, signing['ANDROID_KEY_ALIAS'])
        @runner.call('jarsigner', '-verify', artifact)
      end
    ensure
      SIGNING_KEYS.each { |key| signing[key] ? @env[key] = signing[key] : @env.delete(key) }
    end
    File.open(output_file, File::WRONLY | File::CREAT | File::EXCL, 0600) { |file| IO.copy_stream(artifact, file) }
    output_file
  end

  private

  def installed_version(tool)
    command = tool == 'php' ? ['php', '-r', 'echo PHP_VERSION;'] : ['node', '--version']
    cleared = SIGNING_KEYS.to_h { |key| [key, nil] }
    output, status = Open3.capture2e(cleared, *command)
    version = output.strip.sub(/\Av/, '')
    raise "Could not check #{tool} version." unless status.success? && version.match?(/\A\d+\.\d+\.\d+(?:[-+][A-Za-z0-9.-]+)?\z/)
    version
  rescue Errno::ENOENT
    raise "Required build tool not found: #{tool}"
  end

  def required_env(key)
    value = @env[key]
    raise "Missing required build setting: #{key}" unless value.is_a?(String) && !value.empty?
    value
  end

  def same_path?(actual, expected)
    actual = File.realpath(actual)
    expected = File.expand_path(expected)
    Gem.win_platform? ? actual.casecmp?(expected) : actual == expected
  end

  def checked_asset(key, workspace, filename)
    path = File.realpath(required_env(key))
    raise 'Invalid clinic image path.' unless same_path?(path, File.join(workspace, filename)) && File.file?(path)
    raise 'Clinic build image must be PNG.' unless File.binread(path, 8) == "\x89PNG\r\n\x1A\n".b
    path
  end
end
