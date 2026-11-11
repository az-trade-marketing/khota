<?php

namespace App\Http\Controllers;

use App\Exports\ChildrenTemplate;
use App\Models\Child;
use App\Models\HomeRecording;
use App\Services\ChildDataService;
use App\Services\Settings;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;

class FileController extends Controller
{
    public function darLogo(Settings $s)
    {
        $p = $s->get('dar_logo');
        abort_unless($p && Storage::disk('local')->exists($p), 404);

        return response()->file(Storage::disk('local')->path($p), ['Cache-Control' => 'public, max-age=86400']);
    }

    /** Private home recording, signed URL + access check; BinaryFileResponse supports Range requests. */
    public function recording(HomeRecording $recording)
    {
        $u = auth()->user();
        abort_unless($u->can('view', $recording->child) || $u->can('recordings.review_all'), 403);
        abort_unless(Storage::disk('local')->exists($recording->file_path), 404);

        return response()->file(Storage::disk('local')->path($recording->file_path), [
            'Content-Type' => $recording->mime ?: 'audio/webm', 'Cache-Control' => 'private, max-age=3600', 'X-Robots-Tag' => 'noindex',
        ]);
    }

    public function childrenTemplate()
    {
        abort_unless(auth()->user()->can('children.manage'), 403);

        return Excel::download(new ChildrenTemplate, 'khota-children-template.xlsx');
    }

    /** Admin: download ALL data of one child as JSON (CLAUDE.md §3), audited. */
    public function childExport(Child $child, ChildDataService $svc)
    {
        abort_unless(auth()->user()->can('children.data_export'), 403);
        $json = json_encode($svc->export($child), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        activity('children')->causedBy(auth()->user())->performedOn($child)->log('child data exported');

        return response($json, 200, [
            'Content-Type' => 'application/json; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="'.$child->code.'-data.json"',
        ]);
    }
}
