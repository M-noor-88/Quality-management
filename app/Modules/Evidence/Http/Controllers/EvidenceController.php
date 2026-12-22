<?php

declare(strict_types=1);

namespace App\Modules\Evidence\Http\Controllers;

use App\Modules\Evidence\Actions\UploadEvidenceAction;
use App\Modules\Evidence\Exceptions\EvidenceNotFound;
use App\Modules\Evidence\Exceptions\FileServiceException;
use App\Modules\Evidence\Http\Requests\UploadEvidenceRequest;
use App\Modules\Evidence\Models\EvidenceFile;
use App\Modules\Evidence\Storage\EvidenceStorage;
use App\Modules\Evidence\Support\EvidenceData;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Evidence upload + retrieval (tenant context). Upload returns JSON (the data-entry form posts it
 * via XHR and needs the new id + signed URL back). Download is reachable ONLY via a valid temporary
 * signed route (`signed` middleware) — there is no public path; bytes are streamed from the active
 * storage backend (local disk or File Service proxy), and the key comes from the in-tenant DB row,
 * never the URL. Response headers (type, disposition, length) come from the DB row.
 */
final class EvidenceController
{
    private const CHUNK_BYTES = 8192;

    public function store(UploadEvidenceRequest $request, UploadEvidenceAction $action): JsonResponse
    {
        $evidence = $action->execute($request->file('file'), (int) $request->user()->id);

        return response()->json(EvidenceData::one($evidence), 201);
    }

    public function download(EvidenceFile $evidence, EvidenceStorage $storage): StreamedResponse
    {
        try {
            $stream = $storage->stream($evidence->storage_path);
        } catch (EvidenceNotFound) {
            abort(404);
        } catch (FileServiceException $e) {
            report($e);
            abort(502);
        }

        $disposition = HeaderUtils::makeDisposition(
            $evidence->isImage() ? HeaderUtils::DISPOSITION_INLINE : HeaderUtils::DISPOSITION_ATTACHMENT,
            $evidence->original_name,
            Str::ascii($evidence->original_name),
        );

        return new StreamedResponse(function () use ($stream): void {
            while (! feof($stream)) {
                $chunk = fread($stream, self::CHUNK_BYTES);

                if ($chunk === false) {
                    break;
                }

                echo $chunk;
                flush();

                if (connection_aborted()) {
                    break;
                }
            }

            fclose($stream);
        }, 200, [
            'Content-Type' => $evidence->mime_type,
            'Content-Disposition' => $disposition,
            'Content-Length' => (string) $evidence->size_bytes,
        ]);
    }
}
