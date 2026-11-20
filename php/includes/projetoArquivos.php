<?php

function projectAttachmentDirectory(int $projectId): string
{
    return dirname(__DIR__, 2) . '/uploads/projetos/' . $projectId;
}

function projectAttachmentPath(int $projectId, string $storedName): ?string
{
    if ($projectId <= 0 || $storedName === '' || basename($storedName) !== $storedName) {
        return null;
    }

    return projectAttachmentDirectory($projectId) . '/' . $storedName;
}

function isPreviewableAttachment(string $mimeType): bool
{
    return $mimeType === 'application/pdf'
        || in_array($mimeType, ['image/jpeg', 'image/png', 'image/gif', 'image/webp'], true);
}
