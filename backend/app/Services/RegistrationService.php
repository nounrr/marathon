<?php

namespace App\Services;

use App\Enums\CertificateStatus;
use App\Enums\RegistrationStatus;
use App\Models\MedicalCertificate;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class RegistrationService
{
    public function __construct(
        private readonly BibService $bibs,
        private readonly Notifier $notifier,
    ) {}

    /**
     * Une inscription payée est confirmée dès que son certificat est validé :
     * le numéro de dossard est attribué à ce moment.
     */
    public function confirmIfReady(Registration $registration): bool
    {
        $registration->loadMissing('race', 'certificate', 'user');

        if ($registration->status !== RegistrationStatus::Paid || ! $registration->certificateApproved()) {
            return false;
        }

        $registration->status = RegistrationStatus::Confirmed;
        $this->bibs->assign($registration);

        $this->notifier->push($registration->user, 'registration_confirmed', [
            'race' => $registration->race->getTranslation('name', $registration->user->preferredLocale()),
            'bib' => $registration->bib_number,
        ], ['registration_id' => $registration->ulid]);

        return true;
    }

    public function storeCertificate(Registration $registration, UploadedFile $file): MedicalCertificate
    {
        $previous = $registration->certificate;
        if ($previous?->file_path) {
            Storage::disk('local')->delete($previous->file_path);
        }

        $path = $file->storeAs('certificates', $registration->ulid.'-'.now()->timestamp.'.'.$file->extension(), 'local');

        return MedicalCertificate::updateOrCreate(
            ['registration_id' => $registration->id],
            [
                'file_path' => $path,
                'status' => CertificateStatus::Uploaded,
                'consent_at' => now(),
                'reviewed_by' => null,
                'reviewed_at' => null,
                'reject_reason' => null,
            ],
        );
    }

    public function approveCertificate(MedicalCertificate $certificate, User $admin): void
    {
        $certificate->update([
            'status' => CertificateStatus::Approved,
            'reviewed_by' => $admin->id,
            'reviewed_at' => now(),
            'reject_reason' => null,
        ]);

        $registration = $certificate->registration;
        if (! $this->confirmIfReady($registration)) {
            $this->notifier->push($registration->user, 'certificate_approved', [], ['registration_id' => $registration->ulid]);
        }
    }

    public function rejectCertificate(MedicalCertificate $certificate, User $admin, string $reason): void
    {
        $certificate->update([
            'status' => CertificateStatus::Rejected,
            'reviewed_by' => $admin->id,
            'reviewed_at' => now(),
            'reject_reason' => $reason,
        ]);

        $registration = $certificate->registration;
        $this->notifier->push($registration->user, 'certificate_rejected', ['reason' => $reason], ['registration_id' => $registration->ulid]);
        $this->notifier->mail($registration->user, 'certificate_rejected', ['reason' => $reason]);
    }
}
