<?php

namespace App\Services\Document;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DocumentTemplateService
{
    protected string $templatePath;

    public function __construct()
    {
        $this->templatePath = config('document.template_path', resource_path('document-templates'));
    }

    /**
     * List available document templates.
     *
     * @return array<string, array{path: string, name: string, size: int}>
     */
    public function listTemplates(): array
    {
        $templates = [];

        if (! is_dir($this->templatePath)) {
            return $templates;
        }

        foreach (scandir($this->templatePath) as $file) {
            if ($file === '.' || $file === '..') {
                continue;
            }

            $filePath = $this->templatePath.'/'.$file;
            if (! is_file($filePath)) {
                continue;
            }

            $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
            if (! in_array($ext, ['docx', 'doc'], true)) {
                continue;
            }

            $templates[$file] = [
                'path' => $filePath,
                'name' => $file,
                'size' => filesize($filePath),
            ];
        }

        return $templates;
    }

    /**
     * Check if a template exists.
     */
    public function exists(string $name): bool
    {
        return file_exists($this->templatePath.'/'.$name);
    }

    /**
     * Get template path.
     */
    public function path(string $name): string
    {
        return $this->templatePath.'/'.$name;
    }

    /**
     * Store an uploaded template file.
     *
     * @return string Stored filename
     */
    public function storeTemplate(\Illuminate\Http\UploadedFile $file): string
    {
        $fileName = Str::random(16).'_'.$file->getClientOriginalName();
        $file->storeAs('document-templates', $fileName);

        return $fileName;
    }
}
