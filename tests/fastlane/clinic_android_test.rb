require 'minitest/autorun'
require 'tmpdir'
require 'fileutils'
require_relative '../../fastlane/clinic_android'

class ClinicAndroidBuildTest < Minitest::Test
  PNG = "\x89PNG\r\n\x1A\nfixture".b

  def setup
    @temporary = Dir.mktmpdir('clinic-android-test-')
    @workspace = File.join(@temporary, 'session')
    @project = File.join(@workspace, 'project')
    @outputs = File.join(@workspace, 'outputs')
    FileUtils.mkdir_p([@project, @outputs])
    File.write(File.join(@project, '.env.example'), "APP_NAME=Dlinic\nTENANCY_MODE=hub\nNATIVEPHP_ANDROID_TRUSTED_ORIGIN=\n")
    File.binwrite(File.join(@workspace, 'clinic-icon.png'), PNG)
    File.binwrite(File.join(@workspace, 'clinic-splash.png'), PNG)
    @config_path = File.join(@workspace, 'clinic_config.json')
    File.write(@config_path, JSON.generate({
      app_name: 'عيادة النور', android_package_name: 'com.example.clinic', version: '1.2.3',
      clinic_slug: 'clinic-one', app_mode: 'white_label', build_number: 7
    }))
    @keystore = File.join(@temporary, 'test-keystore')
    File.write(@keystore, 'fixture')
    @environment = {
      'BUILD_WORKSPACE_DIR' => @workspace, 'CLINIC_ICON_PATH' => File.join(@workspace, 'clinic-icon.png'),
      'CLINIC_SPLASH_PATH' => File.join(@workspace, 'clinic-splash.png'),
      'ANDROID_KEYSTORE_FILE' => @keystore, 'ANDROID_KEYSTORE_PASSWORD' => 'test-secret',
      'ANDROID_KEY_ALIAS' => 'test-alias', 'ANDROID_KEY_PASSWORD' => 'test-secret-2',
      'NATIVEPHP_ANDROID_TRUSTED_ORIGIN' => 'https://backend.example.org'
    }
    @options = { clinic_json_path: @config_path, output_dir: @outputs, output_name: 'clinic_b1.aab' }
    @commands = []
    @signing_seen = []
    @version_checker = ->(tool) { tool == 'php' ? '8.3.37' : '24.23.0' }
    @runner = lambda do |*command|
      @commands << command
      @signing_seen << @environment['ANDROID_KEYSTORE_PASSWORD']
      if command.include?('native:install')
        android = File.join(@project, 'nativephp/android')
        FileUtils.mkdir_p(android)
        File.write(File.join(android, Gem.win_platform? ? 'gradlew.bat' : 'gradlew'), 'fixture')
        library = File.join(android, 'app/src/main/staticLibs/arm64-v8a')
        FileUtils.mkdir_p(library)
        File.write(File.join(library, 'libphp.a'), 'fixture')
      elsif command.include?('bundleRelease')
        destination = File.join(@project, 'nativephp/android/app/build/outputs/bundle/release')
        FileUtils.mkdir_p(destination)
        File.binwrite(File.join(destination, 'app-release.aab'), 'test bundle')
      end
    end
  end

  def teardown
    FileUtils.remove_entry(@temporary) if @temporary && File.directory?(@temporary)
  end

  def test_build_uses_snapshot_and_keeps_signing_credentials_out_of_env_file
    result = builder.run(@options)
    assert_equal 'test bundle', File.binread(result)
    assert_equal PNG, File.binread(File.join(@project, 'public/icon.png'))
    assert_equal PNG, File.binread(File.join(@project, 'public/splash.png'))
    content = File.read(File.join(@project, '.env'), encoding: 'UTF-8')
    assert_includes content, 'APP_NAME="عيادة النور"'
    assert_includes content, 'DEDICATED_CLINIC_SLUG="clinic-one"'
    assert_includes content, 'NATIVEPHP_ANDROID_TRUSTED_ORIGIN="https://backend.example.org"'
    assert_includes content, 'DB_CONNECTION="sqlite"'
    assert_includes content, 'DB_DATABASE=":memory:"'
    assert_includes content, 'TENANCY_MULTI_DATABASE="false"'
    assert_includes content, 'NATIVEPHP_APP_VERSION_CODE="7"'
    refute_includes content, 'test-secret'
    assert_equal 'com.example.clinic', @environment['NATIVEPHP_APP_ID']
    assert @commands.any? { |command| command.include?('native:install') }
    assert @commands.any? { |command| command.include?('clinic-apps:prepare-android') }
    assert @commands.any? { |command| command.include?('bundleRelease') }
    sign = @commands.find { |command| command.first == 'jarsigner' && command.include?('-keystore') }
    assert_includes sign, '-storepass:env'
    refute_includes sign, 'test-secret'
    assert @commands.any? { |command| command.first == 'jarsigner' && command.include?('-verify') }
    assert_equal [nil, nil, nil, nil, nil, nil, nil, 'test-secret', 'test-secret'], @signing_seen
  end

  def test_missing_signing_stops_before_modifying_the_checkout
    @environment.delete('ANDROID_KEY_PASSWORD')
    assert_raises(RuntimeError) { builder.run(@options) }
    refute File.exist?(File.join(@project, '.env'))
    assert_empty @commands
  end

  def test_missing_native_php_binary_stops_before_preparing_or_building
    @runner = ->(*command) { @commands << command }
    error = assert_raises(RuntimeError) { builder.run(@options) }
    assert_match(/PHP binaries are missing/, error.message)
    refute @commands.any? { |command| command.include?('clinic-apps:prepare-android') }
    refute @commands.any? { |command| command.include?('bundleRelease') }
  end

  def test_missing_or_invalid_build_number_stops_before_modifying_the_checkout
    [nil, 0, -1, 'abc', 1.5, 2_100_000_001].each do |value|
      config = JSON.parse(File.read(@config_path))
      value.nil? ? config.delete('build_number') : config['build_number'] = value
      File.write(@config_path, JSON.generate(config))
      assert_match(/build number/, assert_raises(RuntimeError) { builder.run(@options) }.message, "value #{value.inspect}")
      refute File.exist?(File.join(@project, '.env'))
      assert_empty @commands
    end
  end

  def test_existing_output_is_not_overwritten
    path = File.join(@outputs, 'clinic_b1.aab')
    File.binwrite(path, 'preserve')
    assert_raises(RuntimeError) { builder.run(@options) }
    assert_equal 'preserve', File.binread(path)
    assert_empty @commands
  end

  def test_rejects_checkout_outside_the_session
    assert_raises(RuntimeError) { builder(@temporary).run(@options) }
    assert_empty @commands
  end

  def test_old_php_is_rejected_before_modifying_the_checkout
    @version_checker = ->(tool) { tool == 'php' ? '8.2.12' : '24.23.0' }
    assert_match(/PHP 8\.3/, assert_raises(RuntimeError) { builder.run(@options) }.message)
    refute File.exist?(File.join(@project, '.env'))
    assert_empty @commands
  end

  def test_special_characters_are_kept_without_dotenv_variable_expansion
    config = JSON.parse(File.read(@config_path))
    config['app_name'] = 'Clinic "A" & $1'
    File.write(@config_path, JSON.generate(config))
    builder.run(@options)
    line = File.readlines(File.join(@project, '.env'), encoding: 'UTF-8').find { |item| item.start_with?('APP_NAME=') }
    assert_includes line, '\\$1'
    assert_equal config['app_name'], @environment['APP_NAME']
  end

  private

  def builder(root = @project)
    ClinicAndroidBuild.new(project_root: root, environment: @environment, runner: @runner, version_checker: @version_checker)
  end
end
