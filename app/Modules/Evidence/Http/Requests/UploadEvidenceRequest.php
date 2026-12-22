<?php

declare(strict_types=1);

namespace App\Modules\Evidence\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates an evidence upload: a single file within the size cap and on the allowed-type
 * whitelist (config/evidence.php). Authorization (the `upload_evidence` permission) is enforced
 * by the `rbac:upload_evidence` middleware on the route.
 */
final class UploadEvidenceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var list<string> $extensions */
        $extensions = (array) config('evidence.allowed_extensions', []);

        return [
            'file' => [
                'required',
                'file',
                'max:'.(int) config('evidence.max_size_kb', 10240),
                'mimes:'.implode(',', $extensions),
            ],
        ];
    }
}
