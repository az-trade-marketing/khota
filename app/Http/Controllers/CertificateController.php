<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Services\Reports\PdfReports;
use Illuminate\Support\Facades\DB;

/** UPDATE-07 W5 certificates: the PDF (whoever may see the learner) and the public QR check (initial + achievement + date only). */
class CertificateController extends Controller
{
    public function pdf(Child $child, int $cert, PdfReports $pdf)
    {
        $c = DB::table('certificates')->where('id', $cert)->where('child_id', $child->id)->whereNull('revoked_at')->first() ?? abort(404);
        activity('certificates')->causedBy(auth()->user())->performedOn($child)->withProperties(['certificate' => $c->id])->log('certificate printed');

        return response($pdf->award($child, $c), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename="'.$c->code.'.pdf"']);
    }

    public function verify(string $code)
    {
        $c = DB::table('certificates')->where('code', $code)->first();
        $child = $c ? Child::withoutGlobalScopes()->find($c->child_id) : null;
        $initial = $child ? mb_substr(trim($child->name), 0, 1).'.' : null;

        return response()->view('pages.certificate-verify', ['c' => $c, 'initial' => $initial], $c ? 200 : 404)->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
