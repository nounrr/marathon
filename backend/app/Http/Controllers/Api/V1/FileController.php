<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\MedicalCertificate;
use App\Models\Message;
use App\Models\Order;
use App\Models\VolunteerCertificate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Fichiers privés (certificats, reçus, pièces jointes) : servis seulement par
 * des URL signées valables 10 minutes (middleware « signed »).
 */
class FileController extends Controller
{
    public function certificate(MedicalCertificate $certificate): StreamedResponse
    {
        abort_if($certificate->file_path === null, 404);

        return Storage::disk('local')->response($certificate->file_path);
    }

    public function receipt(Order $order): StreamedResponse
    {
        abort_if($order->receipt_path === null, 404);

        return Storage::disk('local')->response($order->receipt_path, 'recu-'.$order->ulid.'.pdf');
    }

    public function volunteerCertificate(VolunteerCertificate $certificate): StreamedResponse
    {
        return Storage::disk('local')->response($certificate->file_path, 'attestation-benevole.pdf');
    }

    public function chatAttachment(Message $message): StreamedResponse
    {
        abort_if($message->attachment_path === null || $message->isDeleted(), 404);

        return Storage::disk('local')->response($message->attachment_path);
    }
}
