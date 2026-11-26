import { execFile } from 'node:child_process';
import { createHash } from 'node:crypto';
import { createReadStream } from 'node:fs';
import { realpath, stat } from 'node:fs/promises';
import { isAbsolute, relative, resolve, sep } from 'node:path';
import { promisify } from 'node:util';

const phases = ['backend', 'prebuild-ui', 'candidate'];
const roles = ['patient', 'doctor'];
const cohorts = ['A', 'B'];
const doctors = ['yassin', 'farida'];
const sha256 = /^[a-f0-9]{64}$/;
const runTool = promisify(execFile);

function populated(value) {
  return typeof value === 'string' && Boolean(value.trim());
}

function validTime(value) {
  return typeof value === 'string' && /^\d{4}-\d\d-\d\dT\d\d:\d\d:\d\d(?:\.\d{1,3})?Z$/.test(value)
    && Number.isFinite(Date.parse(value));
}

function insideWindow(value, start, end) {
  return validTime(value) && Date.parse(value) >= start && Date.parse(value) <= end;
}

function sameFields(left, right, fields) {
  return Boolean(left && right && fields.every(key => populated(right[key]) && left[key] === right[key]));
}

function bound(report, context) {
  return sameFields(report, context, ['sourceFingerprint', 'backendDeploymentId']);
}

function releasePhone(phone) {
  return phone?.isPhysical === true && !/^emulator-\d+$/.test(phone.deviceRef ?? '')
    && populated(phone.deviceRef) && populated(phone.model)
    && Number.isInteger(phone.api) && phone.api >= 30
    && ['armeabi-v7a', 'arm64-v8a', 'x86_64'].includes(phone.abi)
    && populated(phone.webViewVersion);
}

export function validInventory(inventory) {
  if (!Array.isArray(inventory?.scenarios) || !inventory.scenarios.length) return false;
  const seen = new Set();
  const coverage = new Set();
  for (const row of inventory.scenarios) {
    if (!populated(row?.id) || seen.has(row.id) || !Number.isInteger(row.section) || row.section < 1
      || row.section > 6 || !roles.includes(row.role) || !cohorts.includes(row.cohort)
      || !populated(row.routeAction) || !populated(row.expected) || typeof row.requiresServerReadback !== 'boolean'
      || typeof row.requiresAccessibility !== 'boolean'
      || !Array.isArray(row.phases) || !row.phases.length || new Set(row.phases).size !== row.phases.length
      || row.phases.some(phase => !phases.includes(phase))) return false;
    seen.add(row.id);
    for (const phase of row.phases) coverage.add([phase, row.section, row.role, row.cohort].join('/'));
  }
  return coverage.size === phases.length * 6 * roles.length * cohorts.length;
}

function passRows(report, inventory, phase, context, start, end, candidate, phone) {
  if (!bound(report, context) || report.result !== 'pass' || !Array.isArray(report.scenarios)
    || !insideWindow(report.timestamp, start, end) || !validInventory(inventory)) return false;
  const required = inventory.scenarios.filter(row => row.phases.includes(phase));
  if (report.scenarios.length !== required.length) return false;
  const results = new Map(report.scenarios.map(row => [row?.id, row]));
  return required.every(expected => {
    const row = results.get(expected.id);
    return Boolean(row && bound(row, context) && row.result === 'pass' && row.phase === phase
      && ['section', 'routeAction', 'role', 'cohort', 'expected'].every(key => row[key] === expected[key])
      && populated(row.observed) && populated(row.evidence)
      && (!expected.requiresServerReadback || populated(row.serverCorrelation))
      && (phase !== 'candidate' || !expected.requiresAccessibility || accessibilityProof(row.accessibility))
      && insideWindow(row.timestamp, start, Date.parse(report.timestamp))
      && (phase !== 'candidate' || candidateBound(row, context, candidate, phone)));
  });
}

function candidateBound(report, context, candidate, phone) {
  return bound(report, context)
    && sameFields(report.candidate, candidate, ['applicationId', 'versionName', 'apkSha256', 'signerSha256'])
    && report.candidate.versionCode === candidate.versionCode
    && sameFields(report.phone, phone, ['deviceRef', 'model', 'abi', 'webViewVersion', 'installedPackage',
      'installedApkSha256', 'installedSignerSha256', 'installMethod'])
    && report.phone.api === phone.api && report.phone.isPhysical === true && report.phone.qemuFlag === phone.qemuFlag
    && report.phone.installedVersionCode === phone.installedVersionCode;
}

function accessibilityProof(report) {
  return Boolean(report && ['talkBackLabels', 'focusOrder', 'announcements', 'touchTargets', 'rtl', 'keyboardInput']
    .every(key => report[key] === true) && populated(report.evidence));
}

function safePhoneUpdate(preflight, context, candidate, now) {
  return Boolean(bound(preflight, context) && preflight.result === 'pass'
    && validTime(preflight.timestamp) && Date.parse(preflight.timestamp) > Date.parse(candidate.inspectedAt)
    && Date.parse(preflight.timestamp) <= now && populated(preflight.evidence)
    && preflight.isPhysical === true && !/^emulator-\d+$/.test(preflight.deviceRef ?? '')
    && sha256.test(preflight.deviceRef ?? '') && preflight.qemuFlag === '0' && populated(preflight.model)
    && Number.isInteger(preflight.api) && preflight.api >= 30
    && ['armeabi-v7a', 'arm64-v8a', 'x86_64'].includes(preflight.abi)
    && populated(preflight.webViewVersion)
    && preflight.applicationId === candidate.applicationId
    && preflight.candidateVersionCode === candidate.versionCode
    && preflight.candidateApkSha256 === candidate.apkSha256
    && Number.isSafeInteger(preflight.installedVersionCode) && preflight.installedVersionCode > 0
    && preflight.installedVersionCode < candidate.versionCode
    && preflight.installedSignerSha256 === candidate.signerSha256
    && preflight.candidateSignerSha256 === candidate.signerSha256
    && preflight.sameSigner === true && preflight.dataPreserved === true
    && preflight.installMethod === 'adb-install-r'
    && preflight.uninstallAttempted === false && preflight.dataClearAttempted === false);
}

function cohortProof(report, context) {
  if (!bound(report, context) || report.result !== 'pass' || !populated(report.evidence)) return false;
  const group = cohorts.map(cohort => report[cohort]);
  const journeys = ['success', 'unsuccessful', 'recovery'];
  if (!group.every((entry, index) => entry && entry.doctor === doctors[index]
    && ['doctorRef', 'clinicRef', 'branchRef', 'specialtyRef', 'persistedDataEvidence'].every(key => populated(entry[key]))
    && journeys.every(journey => populated(entry.patients?.[journey])))) return false;

  return ['doctorRef', 'clinicRef', 'branchRef', 'specialtyRef'].every(key => group[0][key] !== group[1][key])
    && new Set(group.flatMap(entry => journeys.map(journey => entry.patients[journey]))).size === 6;
}

function credentialProof(account, context) {
  if (!bound(account, context) || account.result !== 'pass' || account.mode !== 'sandbox_test'
    || !populated(account.merchantRef) || !populated(account.evidence)
    || !['encryptedAtRest', 'serverOnlyKey', 'restrictedAccess', 'callbackRegistered']
      .every(key => account[key] === true)) return false;

  const channels = account.channels;
  if (!channels || Object.keys(channels).sort().join(',') !== 'card,cash,wallet') return false;
  const channelRows = ['card', 'wallet', 'cash'].map(key => channels[key]);
  if (!channelRows.every(row => row?.enabled === true && row.verifiedTestIntegration === true
    && populated(row.integrationRef)) || new Set(channelRows.map(row => row.integrationRef)).size !== 3) return false;

  return channels.cash.providerType === 'CASH' && channels.cash.providerTypeVerified === true
    && channels.cash.sandboxSettlementVerified === true;
}

function genuineProvider(run, account, cohort, context, candidate, phone, installTime, now) {
  if (!run || !credentialProof(account, context) || !candidateBound(run, context, candidate, phone)
    || !insideWindow(run.timestamp, installTime, now) || run.result !== 'pass' || run.mode !== 'sandbox_test'
    || run.merchantRef !== account.merchantRef || !populated(run.evidence) || !cohort?.patients) return false;

  return ['card', 'wallet', 'cash'].every(channel => {
    const attempt = run.channels?.[channel];
    const configured = account.channels[channel];
    return attempt?.integrationRef === configured.integrationRef
      && attempt.success?.patientRef === cohort.patients.success
      && attempt.unsuccessful?.patientRef === cohort.patients.unsuccessful
      && attempt.recovery?.patientRef === cohort.patients.recovery
      && populated(attempt.success?.transactionRef) && populated(attempt.success?.callbackCorrelation)
      && populated(attempt.success?.serverReadback) && attempt.success.authenticatedProcessedCallback === true
      && attempt.success.integrationRef === configured.integrationRef
      && attempt.success.merchantRef === account.merchantRef
      && populated(attempt.success.bookingRef) && Number.isSafeInteger(attempt.success.amountMinor)
      && attempt.success.amountMinor > 0 && /^[A-Z]{3}$/.test(attempt.success.currency ?? '')
      && attempt.success.matchedQuote === true && attempt.success.financialEffects === 1
      && populated(attempt.unsuccessful?.transactionOrAttemptRef)
      && populated(attempt.unsuccessful?.serverReadback) && attempt.unsuccessful.financialEffects === 0
      && ['declined', 'cancelled', 'interrupted'].includes(attempt.unsuccessful.outcome)
      && attempt.recovery?.outcome === 'retry' && populated(attempt.recovery.serverReadback);
  });
}

function withinP95(samples, limit) {
  if (!Array.isArray(samples) || samples.length < 20
    || samples.some(sample => !Number.isFinite(sample) || sample < 0)) return false;
  const ordered = [...samples].sort((a, b) => a - b);
  return ordered[Math.ceil(ordered.length * 0.95) - 1] <= limit;
}

function performancePassed(report, context, candidate, phone, installTime, now) {
  return Boolean(report && candidateBound(report, context, candidate, phone)
    && insideWindow(report.timestamp, installTime, now) && report.result === 'pass'
    && populated(report.evidence) && populated(report.workload) && populated(report.networkProfile)
    && roles.every(role => {
      const run = report.roles?.[role];
      return run && withinP95(run.warmMs, 200) && withinP95(run.coldMs, 3000)
        && populated(run.criticalActionEvidence) && populated(run.providerTimingEvidence)
        && run.identicalJourneys >= 3 && Number.isInteger(run.identicalJourneys)
        && [run.baselinePssKb, run.finalPssKb].every(value => Number.isSafeInteger(value) && value > 0)
        && (run.finalPssKb - run.baselinePssKb) * 1024 < 75_000_000
        && ['crashes', 'anrs', 'fatalUiErrors'].every(key => run[key] === 0);
    }));
}

export function evaluateAndroidRelease(input, { now = Date.now(), actualApk = null } = {}) {
  const {
    manifest, environment, inventory, backendGate, prebuildUiGate, credentials,
    candidate, phoneInstallPreflight, phone, candidateGate, providers, performance, cohortEvidence,
  } = input;
  const context = { sourceFingerprint: manifest?.sourceFingerprint, backendDeploymentId: environment?.backendDeploymentId };
  const source = sha256.test(context.sourceFingerprint ?? '')
    && context.sourceFingerprint === input.observedSourceFingerprint
    && validTime(manifest?.timestamp) && inventory?.sourceFingerprint === context.sourceFingerprint
    && validInventory(inventory);
  const trust = Boolean(bound(environment, context) && environment.trustedBackendVerified === true && populated(context.backendDeploymentId)
    && populated(environment.trustedBackendEvidence));
  const start = Date.parse(manifest?.timestamp);
  const integrationRefs = doctors.flatMap(doctor => ['card', 'wallet', 'cash']
    .map(channel => credentials?.[doctor]?.channels?.[channel]?.integrationRef));
  const storage = doctors.every(doctor => credentialProof(credentials?.[doctor], context))
    && credentials.yassin.merchantRef !== credentials.farida.merchantRef
    && integrationRefs.every(populated) && new Set(integrationRefs).size === 6;
  const backend = source && trust && storage && backendGate?.targetedAutomatedChecksPassed === true
    && backendGate.releaseDatabaseOverlapPassed === true
    && passRows(backendGate, inventory, 'backend', context, start, now);
  const cohortVerified = cohortProof(cohortEvidence, context);
  const ui = source && trust && cohortVerified && prebuildUiGate?.webBuildPassed === true && prebuildUiGate.vitestPassed === true
    && prebuildUiGate.trustedPlaywrightPassed === true && prebuildUiGate.cohortVerified === true
    && passRows(prebuildUiGate, inventory, 'prebuild-ui', context, start, now);
  const prebuildTime = Math.max(Date.parse(backendGate?.timestamp), Date.parse(prebuildUiGate?.timestamp));
  const approvedSigningProfile = Boolean(trust
    && /^[A-Za-z][A-Za-z0-9_]*(?:\.[A-Za-z][A-Za-z0-9_]*)+$/.test(environment?.approvedApplicationId ?? '')
    && populated(environment.approvedVersionName)
    && Number.isSafeInteger(environment.approvedVersionCode) && environment.approvedVersionCode > 0
    && sha256.test(environment.approvedSignerSha256 ?? ''));
  const buildAuthorized = Boolean(backend && ui && approvedSigningProfile);
  const inspected = buildAuthorized && sameFields(candidate, context, Object.keys(context))
    && populated(candidate.applicationId) && populated(candidate.versionName)
    && Number.isSafeInteger(candidate.versionCode) && candidate.versionCode > 0
    && sha256.test(candidate.apkSha256 ?? '') && candidate.apkSha256 === actualApk?.apkSha256
    && candidate.signerSha256 === actualApk?.signerSha256 && candidate.applicationId === actualApk?.applicationId
    && candidate.versionName === actualApk?.versionName && candidate.versionCode === actualApk?.versionCode
    && sha256.test(candidate.signerSha256 ?? '') && candidate.signerSha256 === environment?.approvedSignerSha256
    && candidate.applicationId === environment?.approvedApplicationId && candidate.versionName === environment?.approvedVersionName
    && candidate.versionCode === environment?.approvedVersionCode
    && candidate.signatureVerified === true && candidate.nonDebuggable === true && actualApk?.nonDebuggable === true && candidate.bundleBoundaryVerified === true
    && populated(candidate.inspectionEvidence)
    && insideWindow(candidate.buildStartedAt, prebuildTime + 1, now)
    && insideWindow(candidate.buildFinishedAt, Date.parse(candidate.buildStartedAt), now)
    && insideWindow(candidate.inspectedAt, Date.parse(candidate.buildFinishedAt), now);
  const phoneUpdateAuthorized = inspected && safePhoneUpdate(phoneInstallPreflight, context, candidate, now);
  const installTime = Date.parse(phone?.installedAt);
  const installed = phoneUpdateAuthorized && releasePhone(phone) && bound(phone, context)
    && phone.deviceRef === phoneInstallPreflight.deviceRef && phone.model === phoneInstallPreflight.model
    && phone.api === phoneInstallPreflight.api && phone.abi === phoneInstallPreflight.abi
    && phone.webViewVersion === phoneInstallPreflight.webViewVersion
    && phone.installedApkSha256 === candidate.apkSha256 && phone.installedPackage === candidate.applicationId
    && phone.installedSignerSha256 === candidate.signerSha256 && phone.installedVersionCode === candidate.versionCode
    && phone.dataPreserved === true && phone.installMethod === 'adb-install-r' && populated(phone.installEvidence)
    && insideWindow(phone.installedAt, Math.max(Date.parse(candidate.inspectedAt), Date.parse(phoneInstallPreflight.timestamp)) + 1, now);
  const phonePassed = installed && passRows(candidateGate, inventory, 'candidate', context, installTime, now, candidate, phone);
  const providerPassed = (doctor, cohort) => installed
    && genuineProvider(providers?.[doctor], credentials?.[doctor], cohortEvidence?.[cohort], context, candidate, phone, installTime, now);
  const perf = installed && performancePassed(performance, context, candidate, phone, installTime, now);
  const gates = {
    sourceAndAcceptanceMatrix: Boolean(source),
    trustedBackend: trust,
    approvedCohorts: cohortVerified,
    dedicatedYassinSandboxCredentials: credentialProof(credentials?.yassin, context),
    dedicatedFaridaSandboxCredentials: credentialProof(credentials?.farida, context),
    secureIndependentServerStorage: Boolean(trust && storage),
    backend: Boolean(backend),
    prebuildUi: Boolean(ui),
    approvedSigningProfile,
    signedReleaseApk: Boolean(inspected),
    safePhysicalPhoneUpdate: Boolean(phoneUpdateAuthorized),
    candidatePhysicalPhone: Boolean(phonePassed),
    yassinGenuinePaymobSandbox: Boolean(providerPassed('yassin', 'A')),
    faridaGenuinePaymobSandbox: Boolean(providerPassed('farida', 'B')),
    candidatePerformance: Boolean(perf),
  };
  return {
    decision: Object.values(gates).every(Boolean) ? 'PASS' : 'BLOCKED',
    buildAuthorized,
    installAuthorized: Boolean(phoneUpdateAuthorized),
    gates,
  };
}

export async function inspectReleaseApk(runDirectory, artifact) {
  if (!populated(artifact) || isAbsolute(artifact) || !artifact.endsWith('.apk')) return null;
  const runRoot = await realpath(runDirectory);
  const apk = await realpath(resolve(runRoot, artifact));
  const location = relative(runRoot, apk);
  if (!location || location === '..' || location.startsWith('..' + sep) || !(await stat(apk)).isFile()) return null;
  const digest = createHash('sha256');
  for await (const chunk of createReadStream(apk)) digest.update(chunk);
  const [{ stdout: signing }, { stdout: badging }] = await Promise.all([
    runTool('apksigner', ['verify', '--print-certs', apk]),
    runTool('aapt', ['dump', 'badging', apk]),
  ]);
  const signers = [...signing.matchAll(/^Signer #\d+ certificate SHA-256 digest: ([a-fA-F0-9]{64})\s*$/gm)];
  const packageFields = badging.match(/^package: name='([^']+)' versionCode='(\d+)' versionName='([^']+)'/m);
  if (signers.length !== 1 || !packageFields) return null;

  return {
    apkSha256: digest.digest('hex'),
    signerSha256: signers[0][1].toLowerCase(),
    applicationId: packageFields[1],
    versionCode: Number(packageFields[2]),
    versionName: packageFields[3],
    nonDebuggable: !/^application-debuggable(?:\s|$)/m.test(badging),
  };
}
