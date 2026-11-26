import { execFileSync } from 'node:child_process';
import { createHash } from 'node:crypto';
import { lstat, readFile, readlink, readdir, realpath, writeFile } from 'node:fs/promises';
import { tmpdir } from 'node:os';
import { join, relative, resolve, sep } from 'node:path';
import { evaluateAndroidRelease, inspectReleaseApk } from './android-release-gates.mjs';

const feature = 'specs/032-android-release-readiness';
const planInputs = ['spec.md', 'plan.md', 'research.md', 'data-model.md', 'quickstart.md', 'tasks.md',
  'contracts/android-workflows.md', 'contracts/paymob-sandbox.md'];
const reports = {
  manifest: 'source-manifest.json',
  environment: 'environment.json',
  inventory: 'acceptance-matrix.json',
  backendGate: 'backend-gate.json',
  prebuildUiGate: 'prebuild-ui-gate.json',
  credentials: 'credential-storage.json',
  cohortEvidence: 'cohorts.json',
  candidate: 'candidate.json',
  phoneInstallPreflight: 'phone-install-preflight.json',
  phone: 'physical-phone.json',
  candidateGate: 'phone-evidence/results.json',
  providers: 'provider-evidence.json',
  performance: 'performance.json',
};
const gateDescriptions = {
  sourceAndAcceptanceMatrix: 'Current source manifest and six-section acceptance inventory',
  trustedBackend: 'Trusted HTTPS backend deployment and authorized rehearsal access',
  approvedCohorts: 'Verified Yassin and Farida workspaces and six authorized patient journeys',
  dedicatedYassinSandboxCredentials: 'Yassin dedicated Paymob Sandbox credentials and account attestation',
  dedicatedFaridaSandboxCredentials: 'Farida dedicated Paymob Sandbox credentials and account attestation',
  secureIndependentServerStorage: 'Encrypted, separate doctor accounts with restricted access on the trusted server',
  backend: 'Passing backend coverage, including release-equivalent database overlap',
  prebuildUi: 'Passing trusted browser coverage across both roles and cohorts',
  approvedSigningProfile: 'Approved release application ID, version and signing certificate',
  signedReleaseApk: 'Verified signed, inspected release APK with approved application ID and version',
  safePhysicalPhoneUpdate: 'Connected physical phone and signer-compatible in-place update with data preservation',
  candidatePhysicalPhone: 'Six-section physical-phone evidence tied to the exact installed APK',
  yassinGenuinePaymobSandbox: 'Yassin Card, Wallet and verified CASH Sandbox journeys for success, failure and recovery',
  faridaGenuinePaymobSandbox: 'Farida Card, Wallet and verified CASH Sandbox journeys for success, failure and recovery',
  candidatePerformance: 'Candidate Arabic journey stability and both roles’ timing and memory measurements',
};

const gateReports = {
  sourceAndAcceptanceMatrix: 'inventory',
  trustedBackend: 'environment',
  approvedCohorts: 'cohortEvidence',
  dedicatedYassinSandboxCredentials: 'credentials',
  dedicatedFaridaSandboxCredentials: 'credentials',
  secureIndependentServerStorage: 'credentials',
  backend: 'backendGate',
  prebuildUi: 'prebuildUiGate',
  approvedSigningProfile: 'environment',
  signedReleaseApk: 'candidate',
  safePhysicalPhoneUpdate: 'phoneInstallPreflight',
  candidatePhysicalPhone: 'candidateGate',
  yassinGenuinePaymobSandbox: 'providers',
  faridaGenuinePaymobSandbox: 'providers',
  candidatePerformance: 'performance',
};

function git(...args) {
  return execFileSync('git', args, { encoding: 'utf8', maxBuffer: 16 * 1024 * 1024 });
}

function excludedSource(path) {
  return path.startsWith('tests/evidence/') || path.startsWith('.aws/') || path.startsWith('storage/')
    || /(?:^|\/)(?:\.env(?:\.(?!example$).*)?|[^/]+\.(?:keystore|jks|sqlite(?:3)?))(?:$|\/)/.test(path);
}

async function sourceManifest() {
  const head = git('rev-parse', 'HEAD').trim();
  const branch = git('branch', '--show-current').trim();
  const names = new Set(git('ls-files', '-z', '--cached', '--others', '--exclude-standard').split('\0').filter(Boolean));
  for (const path of planInputs) names.add(join(feature, path));
  const files = [];
  for (const path of Array.from(names).sort()) {
    if (excludedSource(path)) continue;
    const entry = await lstat(path).catch(error => {
      if (error.code === 'ENOENT') return null;
      throw error;
    });
    if (!entry) {
      files.push({ path, type: 'deleted' });
    } else if (entry.isSymbolicLink()) {
      files.push({ path, type: 'symlink', sha256: createHash('sha256').update(await readlink(path)).digest('hex') });
    } else if (entry.isFile()) {
      const contents = await readFile(path);
      files.push({ path, type: 'file', executable: Boolean(entry.mode & 0o111),
        sha256: createHash('sha256').update(contents).digest('hex') });
    } else {
      throw new Error('Unsupported source input');
    }
  }
  const sourceFingerprint = createHash('sha256').update(JSON.stringify({ head, files })).digest('hex');
  return { timestamp: new Date().toISOString(), branch, head, sourceFingerprint, files };
}

async function readReports(directory) {
  const input = {};
  const unreadable = [];
  for (const [key, filename] of Object.entries(reports)) {
    try {
      input[key] = JSON.parse(await readFile(join(directory, filename), 'utf8'));
    } catch (error) {
      if (error.code !== 'ENOENT') unreadable.push(filename);
    }
  }
  return { input, unreadable };
}

function decisionMarkdown(decision, checkedAt, actualApkSha256, sourceFingerprint, input, unreadable) {
  const verifiedCandidate = decision.gates.signedReleaseApk ? actualApkSha256 : 'Unavailable';
  return [
    '# MyClinic Android release decision',
    '',
    '**' + decision.decision + '**',
    '',
    '- Checked at ' + checkedAt,
    '- Source SHA-256 ' + sourceFingerprint,
    '- Verified release APK SHA-256 ' + verifiedCandidate,
    '- Build authorization **' + (decision.buildAuthorized ? 'PASS' : 'BLOCKED') + '**',
    '- Install authorization **' + (decision.installAuthorized ? 'PASS' : 'BLOCKED') + '**',
    '',
    '| Gate | Result | Evidence |',
    '| --- | --- | --- |',
    ...Object.entries(gateDescriptions).map(([key, description]) => {
      const report = gateReports[key];
      const evidence = input[report] ? '[Report](' + reports[report] + ')' : 'Missing';
      return '| ' + description + ' | ' + (decision.gates[key] ? 'PASS' : 'BLOCKED') + ' | ' + evidence + ' |';
    }),
    ...(unreadable.length ? ['', 'Evidence files that could not be read', '',
      ...unreadable.map(filename => '- ' + filename)] : []),
    '',
  ].join('\n');
}

export async function runReleaseVerification(args) {
  const [mode, requestedDirectory] = args;
  if (args.length !== 2 || !requestedDirectory
    || !['--snapshot', '--authorize-build', '--authorize-install', '--evaluate'].includes(mode)) {
    console.error('Usage: node scripts/verify_android_final_signoff.mjs (--snapshot|--authorize-build|--authorize-install|--evaluate) RUN_DIRECTORY');
    return 2;
  }
  const directory = await realpath(requestedDirectory);
  const releaseRoot = await realpath(resolve(tmpdir(), 'myclinic-android-release'));
  const child = relative(releaseRoot, directory);
  if (!child || child === '..' || child.startsWith('..' + sep) || child.includes(sep)) {
    console.error('Use a new run directory under the Android release evidence directory.');
    return 2;
  }
  const current = await sourceManifest();
  if (mode === '--snapshot') {
    const existing = await readdir(directory);
    if (existing.includes(reports.manifest)) {
      console.error('A source manifest already exists in this run directory.');
      return 2;
    }
    await writeFile(join(directory, reports.manifest), JSON.stringify(current, null, 2) + '\n', { flag: 'wx', mode: 0o600 });
    console.log('Recorded source SHA-256 ' + current.sourceFingerprint);
    return 0;
  }
  const { input, unreadable } = await readReports(directory);
  input.observedSourceFingerprint = current.sourceFingerprint;
  const actualApk = await inspectReleaseApk(directory, input.candidate?.artifact).catch(() => null);
  const actualApkSha256 = actualApk?.apkSha256 ?? null;
  const decision = evaluateAndroidRelease(input, { actualApk });
  if (unreadable.length) {
    decision.decision = 'BLOCKED';
    decision.buildAuthorized = false;
    decision.installAuthorized = false;
  }
  const timestamp = new Date().toISOString();
  const output = mode === '--evaluate' ? 'release-decision.md'
    : mode === '--authorize-build' ? 'build-authorization.json' : 'install-authorization.json';
  const authorized = mode === '--evaluate' ? decision.decision === 'PASS'
    : mode === '--authorize-build' ? decision.buildAuthorized : decision.installAuthorized;
  const contents = mode === '--evaluate'
    ? decisionMarkdown(decision, timestamp, actualApkSha256, current.sourceFingerprint, input, unreadable)
    : JSON.stringify({ timestamp, sourceFingerprint: current.sourceFingerprint,
      backendDeploymentId: input.environment?.backendDeploymentId ?? null,
      apkSha256: decision.gates.signedReleaseApk ? actualApkSha256 : null,
      status: authorized ? 'PASS' : 'BLOCKED', ...decision, unreadable }, null, 2) + '\n';
  await writeFile(join(directory, output), contents, { mode: 0o600 });
  console.log((authorized ? 'PASS ' : 'BLOCKED ') + join(directory, output));
  return authorized ? 0 : 1;
}
