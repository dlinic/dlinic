<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Modules\Clinic\Http\Requests\RejectDoctorKycRequest;
use Modules\Clinic\Services\DoctorKycService;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DoctorKycController extends Controller
{
    public function __construct(protected DoctorKycService $kyc) {}
    /**
     * Display listing of doctors awaiting KYC verification or audit.
     */
    public function index(Request $request): View
    {
        return view('admin.doctor_kyc.index', $this->kyc->listing($request->only(['status', 'clinic_id', 'search'])));
    }

    /**
     * Display detailed verification dossier for a specific doctor.
     */
    public function show(Request $request, int $id): View
    {
        $clinicId = $request->filled('clinic_id') ? $request->integer('clinic_id') : null;
        $doctor = $this->kyc->find($id, $clinicId);

        return view('admin.doctor_kyc.show', compact('doctor'));
    }

    /**
     * Approve doctor verification and grant practice authorization.
     */
    public function approve(Request $request, int $id): RedirectResponse
    {
        $clinicId = $request->filled('clinic_id') ? $request->integer('clinic_id') : null;
        $doctor = $this->kyc->approve($id, auth('web')->id(), $clinicId);

        return redirect()->route('admin.doctor-kyc.index')
            ->with('success', __('admin.messages.kyc_approved', ['name' => $doctor->name]));
    }

    /**
     * Reject doctor verification with reasons.
     */
    public function reject(RejectDoctorKycRequest $request, int $id): RedirectResponse
    {
        $clinicId = $request->filled('clinic_id') ? $request->integer('clinic_id') : null;
        $doctor = $this->kyc->reject($id, (string) $request->validated('reason'), auth('web')->id(), $clinicId);

        return redirect()->route('admin.doctor-kyc.index')
            ->with('warning', __('admin.messages.kyc_rejected', ['name' => $doctor->name]));
    }

    /**
     * Stream a protected doctor KYC document exclusively to authenticated super admins.
     */
    public function document(Request $request, int $doctor, string $type): StreamedResponse
    {
        $clinicId = $request->filled('clinic_id') ? $request->integer('clinic_id') : null;
        $document = $this->kyc->resolveDocument($doctor, $type, $clinicId);
        $inline = $document['inline_safe'] && ! $request->boolean('download');
        $contentType = $document['inline_safe'] ? $document['mime_type'] : 'application/octet-stream';
        $disposition = $inline ? 'inline' : 'attachment';

        $response = Storage::disk($document['disk'])->response(
            $document['path'],
            $document['filename'],
            ['Content-Type' => $contentType],
            $disposition
        );

        // Prevent Cloudflare edge, shared proxies, and browsers from caching KYC documents.
        $response->headers->set('Cache-Control', 'private, no-store, no-cache, must-revalidate, max-age=0');
        $response->headers->set('Pragma', 'no-cache');
        $response->headers->set('Expires', '0');
        $response->headers->set('CDN-Cache-Control', 'no-store');
        $response->headers->set('Cloudflare-CDN-Cache-Control', 'no-store');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Vary', 'Cookie');

        return $response;
    }
}
