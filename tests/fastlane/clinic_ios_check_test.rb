require 'minitest/autorun'
require 'tmpdir'
require 'fileutils'
require_relative '../../fastlane/clinic_ios_check'

class ClinicIosCheckTest < Minitest::Test
  def setup
    @workspace = Dir.mktmpdir('clinic-ios-check-')
    @project = File.join(@workspace, 'project')
    FileUtils.mkdir_p(@project)
    File.write(File.join(@project, '.env.example'), "APP_NAME=Default\nTENANCY_MODE=hub\n")
    @config = { app_name: 'عيادة "أ" $1', ios_bundle_id: 'com.dlinic.clinic-one', clinic_slug: 'clinic-one', version: '1.2.3', build_number: 7, app_mode: 'white_label' }
    write_config
    png('clinic-icon.png', 1024, 1024)
    png('clinic-splash.png', 1024, 2732)
  end

  def teardown
    FileUtils.remove_entry(@workspace) if File.directory?(@workspace)
  end

  def test_prepares_only_the_isolated_clinic_snapshot
    checker.prepare_environment
    env = File.read(File.join(@project, '.env'), encoding: 'UTF-8')
    assert_includes env, 'DEDICATED_CLINIC_SLUG="clinic-one"'
    assert_includes env, 'NATIVEPHP_APP_ID="com.dlinic.clinic-one"'
    assert_includes env, 'TENANCY_MODE="dedicated"'
    assert_includes env, '\\$1'
    assert_includes env, 'DB_DATABASE=":memory:"'
    assert_equal File.binread(File.join(@workspace, 'clinic-icon.png')), File.binread(File.join(@project, 'public', 'icon.png'))
  end

  def test_refuses_to_overwrite_an_existing_environment
    File.write(File.join(@project, '.env'), 'keep')
    assert_raises(RuntimeError) { checker.prepare_environment }
    assert_equal 'keep', File.read(File.join(@project, '.env'))
  end

  def test_rejects_invalid_bundle_id_and_an_outside_checkout
    @config[:ios_bundle_id] = 'com.example.invalid_name'
    write_config
    assert_raises(RuntimeError) { checker }
    assert_raises(RuntimeError) { ClinicIosCheck.new(workspace: @workspace, project_root: @workspace) }
  end

  def test_rejects_invalid_or_small_images
    png('clinic-icon.png', 100, 100)
    assert_raises(RuntimeError) { checker }
  end

  def test_rejects_non_numeric_ios_versions
    @config[:version] = '1.2.3-beta'
    write_config
    assert_raises(RuntimeError) { checker }
  end

  private

  def checker
    ClinicIosCheck.new(workspace: @workspace, project_root: @project)
  end

  def write_config
    File.write(File.join(@workspace, 'clinic_config.json'), JSON.generate(@config))
  end

  def png(name, width, height)
    File.binwrite(File.join(@workspace, name), ClinicIosCheck::PNG_SIGNATURE + [13].pack('N') + 'IHDR' + [width, height].pack('NN'))
  end
end
