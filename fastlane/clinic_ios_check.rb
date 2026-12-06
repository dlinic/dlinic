require 'json'
require 'fileutils'

# Unsigned CI verification only. It never produces or signs a distributable IPA.
class ClinicIosCheck
  PNG_SIGNATURE = "\x89PNG\r\n\x1A\n".b.freeze

  def initialize(workspace:, project_root:)
    @workspace = File.realpath(workspace)
    @root = File.realpath(project_root)
    raise 'iOS check requires a disposable project checkout.' unless same_path?(@root, File.join(@workspace, 'project'))
    config_path = File.join(@workspace, 'clinic_config.json')
    raise 'Clinic configuration must be a regular session file.' if File.symlink?(config_path) || !File.file?(config_path)
    @config = JSON.parse(File.binread(config_path))
    @name = @config.fetch('app_name').to_s
    @bundle_id = @config.fetch('ios_bundle_id').to_s
    @slug = @config.fetch('clinic_slug').to_s
    @version = @config.fetch('version').to_s
    @number = @config.fetch('build_number').to_s
    raise 'Invalid clinic app name.' if @name.empty? || @name.length > 30 || @name.match?(/[\x00-\x1f]/)
    raise 'Invalid iOS bundle ID.' unless @bundle_id.match?(/\A[A-Za-z0-9-]+(?:\.[A-Za-z0-9-]+)+\z/)
    raise 'Invalid clinic slug.' unless @slug.match?(/\A[a-z0-9][a-z0-9-]*\z/i)
    raise 'Invalid app version.' unless @version.match?(/\A\d+\.\d+\.\d+(?:[-.][A-Za-z0-9]+)*\z/)
    raise 'Invalid build number.' unless @number.match?(/\A[1-9][0-9]{0,8}\z/)
    raise 'A white-label clinic is required.' unless @config['app_mode'] == 'white_label'
    @icon = check_png('clinic-icon.png', 1024, 1024)
    @splash = check_png('clinic-splash.png', 375, 667)
  end

  def prepare_environment
    template = File.join(@root, '.env.example')
    destination = File.join(@root, '.env')
    raise 'A fresh environment template is required.' unless File.file?(template) && !File.exist?(destination) && !File.symlink?(destination)
    settings = {
      'APP_NAME' => @name, 'NATIVEPHP_APP_ID' => @bundle_id, 'NATIVEPHP_APP_VERSION' => @version,
      'NATIVEPHP_APP_VERSION_CODE' => @number, 'MOBILE_APP_MODE' => 'white_label',
      'TENANCY_MODE' => 'dedicated', 'DEDICATED_CLINIC_SLUG' => @slug,
      'DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => ':memory:', 'CACHE_STORE' => 'array',
      'SESSION_DRIVER' => 'array', 'QUEUE_CONNECTION' => 'sync', 'TENANCY_MULTI_DATABASE' => 'false'
    }
    content = File.read(template, encoding: 'UTF-8')
    settings.each do |key, value|
      entry = "#{key}=#{JSON.generate(value).gsub('$') { '\\$' }}"
      pattern = /^#{Regexp.escape(key)}=.*$/
      content = content.match?(pattern) ? content.gsub(pattern) { entry } : "#{content.rstrip}\n#{entry}\n"
    end
    File.open(destination, File::WRONLY | File::CREAT | File::EXCL, 0600) { |file| file.write(content) }
    FileUtils.mkdir_p(File.join(@root, 'public'))
    FileUtils.cp(@icon, File.join(@root, 'public', 'icon.png'))
    FileUtils.cp(@splash, File.join(@root, 'public', 'splash.png'))
  end

  def configure_xcode
    require 'xcodeproj'
    ios = File.join(@root, 'nativephp', 'ios')
    project_path = File.join(ios, 'NativePHP.xcodeproj')
    raise 'NativePHP iOS project is missing.' unless File.directory?(project_path)
    project = Xcodeproj::Project.open(project_path)
    targets = project.targets.select { |target| %w[NativePHP NativePHP-simulator].include?(target.name) }
    raise 'NativePHP iOS target is missing.' unless targets.any? { |target| target.name == 'NativePHP' }
    targets.each do |target|
      target.build_configurations.each do |configuration|
        settings = configuration.build_settings
        settings['PRODUCT_BUNDLE_IDENTIFIER'] = @bundle_id
        settings['INFOPLIST_KEY_CFBundleDisplayName'] = @name
        settings['MARKETING_VERSION'] = @version
        settings['CURRENT_PROJECT_VERSION'] = @number
      end
    end
    project.save
    assets = File.join(ios, 'NativePHP', 'Assets.xcassets')
    icon_dir = File.join(assets, 'AppIcon.appiconset')
    raise 'iOS app icon directory is missing.' unless File.directory?(icon_dir)
    FileUtils.cp(@icon, File.join(icon_dir, 'icon.png'))
    splash_dir = File.join(assets, 'LaunchImage.imageset')
    FileUtils.mkdir_p(splash_dir)
    FileUtils.cp(@splash, File.join(splash_dir, 'splash.png'))
    File.write(File.join(splash_dir, 'Contents.json'), JSON.pretty_generate({
      'images' => [{ 'filename' => 'splash.png', 'idiom' => 'universal' }],
      'info' => { 'author' => 'xcode', 'version' => 1 }
    }))
  end

  private

  def same_path?(actual, expected)
    expected = File.expand_path(expected)
    Gem.win_platform? ? actual.casecmp?(expected) : actual == expected
  end

  def check_png(name, min_width, min_height)
    path = File.join(@workspace, name)
    raise 'Clinic image must be a regular session file.' if File.symlink?(path) || !File.file?(path)
    header = File.binread(path, 24)
    raise 'Clinic image must be a PNG.' unless header.bytesize == 24 && header.start_with?(PNG_SIGNATURE) && header[12, 4] == 'IHDR'
    width, height = header[16, 8].unpack('NN')
    raise 'Clinic image is too small.' if width < min_width || height < min_height
    raise 'Clinic icon must be square.' if name == 'clinic-icon.png' && width != height
    path
  end
end

if $PROGRAM_NAME == __FILE__
  raise 'This command is limited to the unsigned GitHub Actions check.' unless ENV['GITHUB_ACTIONS'] == 'true' && ENV['IOS_UNSIGNED_CHECK'] == '1'
  check = ClinicIosCheck.new(workspace: ENV.fetch('GITHUB_WORKSPACE'), project_root: Dir.pwd)
  case ARGV.fetch(0)
  when 'environment' then check.prepare_environment
  when 'xcode' then check.configure_xcode
  else raise 'Unknown iOS check phase.'
  end
end
