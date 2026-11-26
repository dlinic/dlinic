import { describe, expect, it } from 'vitest';
import { evaluateAndroidRelease } from '../../../scripts/android-release-gates.mjs';

const fingerprint = 'a'.repeat(64);
const apkSha256 = 'b'.repeat(64);
const signerSha256 = 'c'.repeat(64);
const context = { sourceFingerprint: fingerprint, backendDeploymentId: 'deployment-test' };
const at = seconds => new Date(Date.UTC(2026, 10, 23, 9, 0, seconds)).toISOString();
const now = Date.parse(at(59));

function passingEvidence() {
    const phases = ['backend', 'prebuild-ui', 'candidate'];
    const roles = ['patient', 'doctor'];
    const scenarios = ['A', 'B'].flatMap(cohort => roles.flatMap(role =>
        Array.from({ length: 6 }, (_, offset) => ({
            id: [cohort, role, offset + 1].join('-'), section: offset + 1, role, cohort,
            routeAction: 'Authorized journey', expected: 'Only authorized data', requiresServerReadback: true,
            requiresAccessibility: true, phases,
        }))));
    const candidateIdentity = { applicationId: 'com.example.release', versionName: '1.2.3', versionCode: 12,
        signerSha256, apkSha256 };
    const candidate = { ...context, ...candidateIdentity, buildStartedAt: at(20), buildFinishedAt: at(25),
        inspectedAt: at(30), signatureVerified: true, nonDebuggable: true, bundleBoundaryVerified: true,
        inspectionEvidence: 'candidate-inspection.json' };
    const device = { deviceRef: 'd'.repeat(64), isPhysical: true, qemuFlag: '0', model: 'Vivo V2237', api: 35,
        abi: 'arm64-v8a', webViewVersion: 'Android System WebView test' };
    const phoneInstallPreflight = { ...device, ...context, result: 'pass', timestamp: at(32),
        applicationId: candidate.applicationId, installedVersionCode: 8, installedSignerSha256: signerSha256,
        candidateVersionCode: candidate.versionCode, candidateApkSha256: apkSha256,
        candidateSignerSha256: signerSha256, sameSigner: true, dataPreserved: true,
        installMethod: 'adb-install-r', uninstallAttempted: false, dataClearAttempted: false,
        evidence: 'phone-install-preflight.json' };
    const phone = { ...device, ...context, installedPackage: candidate.applicationId, installedAt: at(35),
        installedVersionCode: candidate.versionCode, installedApkSha256: apkSha256, installedSignerSha256: signerSha256,
        dataPreserved: true, installMethod: 'adb-install-r', installEvidence: 'install.json' };
    const binding = { ...context, candidate: candidateIdentity, phone };
    const gate = (phase, time) => ({
        ...context, result: 'pass', timestamp: at(time),
        scenarios: scenarios.map(row => ({
        ...row, ...context, ...(phase === 'candidate' ? binding : {}),
            phase, result: 'pass', timestamp: at(time - 1), observed: 'Expected scope',
            evidence: 'workflow.json', serverCorrelation: 'correlation-test',
            accessibility: { talkBackLabels: true, focusOrder: true, announcements: true, touchTargets: true,
                rtl: true, keyboardInput: true, evidence: 'accessibility.json' },
        })),
    });
    const credentials = Object.fromEntries(['yassin', 'farida'].map(doctor => [doctor, {
        ...context, result: 'pass', mode: 'sandbox_test', merchantRef: 'merchant-' + doctor,
        encryptedAtRest: true, serverOnlyKey: true, restrictedAccess: true, callbackRegistered: true,
        channels: Object.fromEntries(['card', 'wallet', 'cash'].map(channel => [channel, {
            enabled: true, integrationRef: ['integration', doctor, channel].join('-'), verifiedTestIntegration: true,
            ...(channel === 'cash' ? { providerType: 'CASH', providerTypeVerified: true, sandboxSettlementVerified: true } : {}),
        }])), evidence: 'credentials.json',
    }]));
    const rehearsalCohort = (doctor, cohort) => ({ doctor, doctorRef: doctor, clinicRef: 'clinic-' + cohort,
        branchRef: 'branch-' + cohort, specialtyRef: 'specialty-' + cohort, persistedDataEvidence: 'cohort.json',
        patients: { success: cohort + '-1', unsuccessful: cohort + '-2', recovery: cohort + '-3' } });
    const cohortEvidence = { ...context, result: 'pass', evidence: 'cohorts.json',
        A: rehearsalCohort('yassin', 'A'), B: rehearsalCohort('farida', 'B') };
    const providers = Object.fromEntries(['yassin', 'farida'].map((doctor, index) => {
        const { patients } = cohortEvidence[index ? 'B' : 'A'];
        return [doctor, {
        ...binding, result: 'pass', timestamp: at(52), mode: 'sandbox_test',
        merchantRef: credentials[doctor].merchantRef, evidence: 'sandbox.json',
        channels: Object.fromEntries(['card', 'wallet', 'cash'].map(channel => [channel, {
            integrationRef: credentials[doctor].channels[channel].integrationRef,
            success: { patientRef: patients.success, transactionRef: 'tx-' + doctor + '-' + channel,
                callbackCorrelation: 'processed-' + doctor + '-' + channel, serverReadback: 'success.json',
                authenticatedProcessedCallback: true, integrationRef: credentials[doctor].channels[channel].integrationRef,
                merchantRef: credentials[doctor].merchantRef, bookingRef: 'booking-' + doctor + '-' + channel,
                amountMinor: 5000, currency: 'EGP', matchedQuote: true, financialEffects: 1 },
            unsuccessful: { patientRef: patients.unsuccessful, transactionOrAttemptRef: 'attempt-' + doctor + '-' + channel,
                outcome: 'declined', financialEffects: 0, serverReadback: 'declined.json' },
            recovery: { patientRef: patients.recovery, outcome: 'retry', serverReadback: 'retry.json' },
        }])),
        }];
    }));
    const rolePerformance = () => ({ warmMs: Array(20).fill(200), coldMs: Array(20).fill(3000),
        criticalActionEvidence: 'critical.json', providerTimingEvidence: 'provider-timing.json',
        identicalJourneys: 3, baselinePssKb: 200000, finalPssKb: 240000, crashes: 0, anrs: 0, fatalUiErrors: 0 });

    return {
        manifest: { ...context, timestamp: at(1) },
        observedSourceFingerprint: fingerprint,
        environment: { ...context, trustedBackendVerified: true, trustedBackendEvidence: 'environment-attestation.json',
            approvedApplicationId: candidate.applicationId, approvedVersionName: candidate.versionName,
            approvedVersionCode: candidate.versionCode, approvedSignerSha256: signerSha256 },
        inventory: { ...context, scenarios },
        backendGate: { ...gate('backend', 10), targetedAutomatedChecksPassed: true, releaseDatabaseOverlapPassed: true },
        prebuildUiGate: { ...gate('prebuild-ui', 15), webBuildPassed: true, vitestPassed: true,
            trustedPlaywrightPassed: true, cohortVerified: true },
        credentials, cohortEvidence, candidate, phoneInstallPreflight, phone, candidateGate: gate('candidate', 50), providers,
        performance: { ...binding, timestamp: at(55), result: 'pass', evidence: 'performance.json',
            workload: 'six sections', networkProfile: 'controlled', roles: { doctor: rolePerformance(), patient: rolePerformance() } },
    };
}

const evaluate = (evidence, actualApkSha256 = apkSha256) => evaluateAndroidRelease(evidence, {
    now,
        actualApk: { ...evidence.candidate, apkSha256: actualApkSha256 },
});

describe('Android release evidence', () => {
    it('authorizes a matching signed APK and signer-compatible physical-phone update with genuine Sandbox evidence', () => {
        const result = evaluate(passingEvidence());
        expect(result).toMatchObject({ decision: 'PASS', buildAuthorized: true, installAuthorized: true });
    });

    it('can authorize the build before packaging has happened', () => {
        const evidence = passingEvidence();
        delete evidence.candidate;
        expect(evaluate(evidence)).toMatchObject({ decision: 'BLOCKED', buildAuthorized: true, installAuthorized: false });
    });

    it.each(['fail', 'skip', 'blocked', undefined])('withholds packaging if a required scenario reports %s', result => {
        const evidence = passingEvidence();
        evidence.backendGate.scenarios[0].result = result;
        expect(evaluate(evidence)).toMatchObject({ decision: 'BLOCKED', buildAuthorized: false, installAuthorized: false });
    });

    it.each([
        ['missing gate', e => delete e.prebuildUiGate],
        ['reused patient', e => { e.cohortEvidence.B.patients.success = e.cohortEvidence.A.patients.success; }],
        ['missing row', e => e.prebuildUiGate.scenarios.pop()],
        ['duplicate row', e => { e.prebuildUiGate.scenarios[1] = e.prebuildUiGate.scenarios[0]; }],
        ['incomplete scope', e => { e.inventory.scenarios = e.inventory.scenarios.filter(row => row.section !== 6); }],
        ['stale source', e => { e.observedSourceFingerprint = 'd'.repeat(64); }],
        ['different deployment', e => { e.backendGate.backendDeploymentId = 'old'; }],
        ['stale window', e => { e.prebuildUiGate.timestamp = at(0); }],
        ['skipped MySQL overlap', e => { e.backendGate.releaseDatabaseOverlapPassed = false; }],
        ['missing approved signer', e => { delete e.environment.approvedSignerSha256; }],
        ['unverified Paymob CASH type', e => { e.credentials.yassin.channels.cash.providerTypeVerified = false; }],
        ['unsupported Paymob CASH Sandbox settlement', e => { e.credentials.farida.channels.cash.sandboxSettlementVerified = false; }],
        ['missing Wallet integration', e => { delete e.credentials.yassin.channels.wallet; }],
        ['reused integration ID', e => { e.credentials.farida.channels.card.integrationRef = e.credentials.yassin.channels.card.integrationRef; }],
    ])('withholds packaging for %s', (_, change) => {
        const evidence = passingEvidence();
        change(evidence);
        expect(evaluate(evidence).buildAuthorized).toBe(false);
    });

    it('recomputes artifact binding and rejects out-of-order build and install times', () => {
        expect(evaluate(passingEvidence(), 'e'.repeat(64)).installAuthorized).toBe(false);
        const evidence = passingEvidence();
        evidence.candidate.buildStartedAt = evidence.prebuildUiGate.timestamp;
        expect(evaluate(evidence).installAuthorized).toBe(false);
        evidence.candidate.buildStartedAt = at(20);
        evidence.phone.installedAt = at(29);
        expect(evaluate(evidence).gates.candidatePhysicalPhone).toBe(false);
    });

    it.each([
        ['emulator target', e => { e.phoneInstallPreflight.deviceRef = 'emulator-5554'; }],
        ['physical-device attestation mismatch', e => { e.phoneInstallPreflight.qemuFlag = '1'; }],
        ['different current signer', e => { e.phoneInstallPreflight.installedSignerSha256 = 'd'.repeat(64); }],
        ['different candidate artifact hash', e => { e.phoneInstallPreflight.candidateApkSha256 = 'e'.repeat(64); }],
        ['candidate version downgrade', e => { e.phoneInstallPreflight.installedVersionCode = e.candidate.versionCode; }],
        ['data wipe requested', e => { e.phoneInstallPreflight.dataClearAttempted = true; }],
        ['uninstall requested', e => { e.phoneInstallPreflight.uninstallAttempted = true; }],
        ['non-preserving install', e => { e.phoneInstallPreflight.installMethod = 'adb-install'; }],
    ])('blocks installation for %s', (_, change) => {
        const evidence = passingEvidence();
        change(evidence);
        expect(evaluate(evidence)).toMatchObject({
            decision: 'BLOCKED', installAuthorized: false, gates: { safePhysicalPhoneUpdate: false },
        });
    });

    it.each([
        ['dedicatedFaridaSandboxCredentials', e => delete e.credentials.farida],
        ['secureIndependentServerStorage', e => { e.credentials.farida.merchantRef = e.credentials.yassin.merchantRef; }],
        ['secureIndependentServerStorage', e => { e.credentials.yassin.serverOnlyKey = false; }],
        ['candidatePhysicalPhone', e => { e.candidateGate.scenarios[0].candidate = { ...e.candidate, apkSha256: 'e'.repeat(64) }; }],
        ['yassinGenuinePaymobSandbox', e => delete e.providers.yassin],
        ['faridaGenuinePaymobSandbox', e => { e.providers.farida.channels.card.success.authenticatedProcessedCallback = false; }],
        ['yassinGenuinePaymobSandbox', e => { delete e.providers.yassin.channels.wallet; }],
        ['yassinGenuinePaymobSandbox', e => { e.providers.yassin.channels.card.success.integrationRef = e.credentials.farida.channels.card.integrationRef; }],
        ['yassinGenuinePaymobSandbox', e => { e.providers.yassin.channels.cash.success.financialEffects = 2; }],
        ['candidatePhysicalPhone', e => { e.candidateGate.scenarios[0].accessibility.talkBackLabels = false; }],
        ['candidatePerformance', e => { e.performance.roles.doctor.warmMs = Array(20).fill(201); }],
    ])('reports missing or invalid %s independently', (key, change) => {
        const evidence = passingEvidence();
        change(evidence);
        expect(evaluate(evidence)).toMatchObject({ decision: 'BLOCKED', gates: { [key]: false } });
    });
});
