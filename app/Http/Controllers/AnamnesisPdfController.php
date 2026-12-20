<?php

namespace App\Http\Controllers;

use App\Models\Anamnesis;
use Dompdf\Dompdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;

class AnamnesisPdfController extends Controller
{
    public function __invoke(Request $request, Anamnesis $anamnesis): Response
    {
        $anamnesis->authorizeAccess($request->user());
        $compact = $request->query('format') === 'customer';
        $anamnesis->load(['customer', 'store', 'user', 'product', 'refractionist', 'attachments']);
        $images = [];
        $disk = Storage::disk('local');
        $previews = $compact ? [] : $anamnesis->attachments->where('file_type', 'additional')->take(15)
            ->merge($anamnesis->attachments->where('file_type', 'autoref'));
        foreach ($previews as $attachment) {
            $path = $attachment->file_path;
            $type = $disk->mimeType($path);
            if (in_array($type, ['image/png', 'image/jpeg'], true)) {
                $image = imagecreatefromstring($disk->get($path));
                if (! $image) {
                    continue;
                }
                $limit = $attachment->file_type === 'autoref' ? 1200 : 150;
                $scale = $limit / max(imagesx($image), imagesy($image));
                if ($scale < 1) {
                    $image = imagescale($image, max(1, (int) (imagesx($image) * $scale)));
                }
                ob_start();
                imagejpeg($image, null, 85);
                $images[$attachment->getKey()] = 'data:image/jpeg;base64,'.base64_encode(ob_get_clean());
                unset($image);
            }
        }
        foreach ([8, 7, 6, 5, 4, 3] as $fontSize) {
            $pdf = new Dompdf;
            $pdf->setPaper($compact ? 'A6' : 'A4', 'landscape');
            $pdf->loadHtml(view('anamnesis.pdf', compact('anamnesis', 'images', 'fontSize', 'compact'))->render(), 'UTF-8');
            $pdf->render();
            if ($pdf->getCanvas()->get_page_count() === 1) {
                break;
            }
        }
        $mode = $request->boolean('print') ? 'inline' : 'attachment';

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => $mode.'; filename="'.preg_replace('/[^A-Za-z0-9_-]/', '_', $anamnesis->code).($compact ? '-customer' : '').'.pdf"',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
