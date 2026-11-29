<?php
declare(strict_types=1);

require_once __DIR__ . '/http.php';

// Reads and updates photos. Every value from the request is a bound parameter.
// https://www.php.net/manual/en/pdo.prepared-statements.php
// The caption update and the tag replace commit together or not at all.
// https://www.php.net/manual/en/pdo.transactions.php

function listPhotos(PDO $pdo, string $q, string $placeId, string $tagId): array
{
    $pattern = likePattern($q);
    $sql = "SELECT
        p.id, p.filename, p.title, p.alt_text, p.caption,
        pl.id AS place_id, pl.name AS place_name,
        s.id AS series_id, s.title AS series_title
      FROM photos AS p
      JOIN places AS pl ON pl.id = p.place_id
      JOIN series AS s ON s.id = p.series_id
      WHERE (? = '' OR pl.id = ?)
        AND (? = '' OR p.id IN (SELECT photo_id FROM photo_tags WHERE tag_id = ?))
        AND (
          ? = ''
          OR p.title LIKE ? ESCAPE '\\'
          OR p.filename LIKE ? ESCAPE '\\'
          OR p.alt_text LIKE ? ESCAPE '\\'
          OR p.caption LIKE ? ESCAPE '\\'
          OR pl.name LIKE ? ESCAPE '\\'
          OR EXISTS (
            SELECT 1
            FROM photo_tags AS pt
            JOIN tags AS t ON t.id = pt.tag_id
            WHERE pt.photo_id = p.id AND t.name LIKE ? ESCAPE '\\'
          )
        )
      ORDER BY p.filename";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        $placeId, $placeId,
        $tagId, $tagId,
        $q, $pattern, $pattern, $pattern, $pattern, $pattern, $pattern,
    ]);
    $rows = $stmt->fetchAll();
    return attachTags($pdo, $rows);
}

function getPhoto(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare(
        "SELECT
          p.id, p.filename, p.title, p.alt_text, p.caption,
          pl.id AS place_id, pl.name AS place_name,
          s.id AS series_id, s.title AS series_title
        FROM photos AS p
        JOIN places AS pl ON pl.id = p.place_id
        JOIN series AS s ON s.id = p.series_id
        WHERE p.id = ?"
    );
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if ($row === false) {
        return null;
    }
    $photos = attachTags($pdo, [$row]);
    return $photos[0];
}

function attachTags(PDO $pdo, array $rows): array
{
    if ($rows === []) {
        return [];
    }
    $ids = [];
    foreach ($rows as $row) {
        $ids[] = (int) $row['id'];
    }
    // The only text added to the SQL is a list of `?` marks, one per id.
    // The ids themselves are bound. See the warning on the PDO prepared-statement page.
    $marks = implode(', ', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare(
        "SELECT pt.photo_id, t.id, t.name
         FROM photo_tags AS pt
         JOIN tags AS t ON t.id = pt.tag_id
         WHERE pt.photo_id IN ($marks)
         ORDER BY t.name"
    );
    $stmt->execute($ids);
    $byPhoto = [];
    foreach ($stmt->fetchAll() as $tag) {
        $photoId = (int) $tag['photo_id'];
        $byPhoto[$photoId][] = [
            'id' => (int) $tag['id'],
            'name' => (string) $tag['name'],
        ];
    }
    $out = [];
    foreach ($rows as $row) {
        $id = (int) $row['id'];
        $out[] = presentPhoto($row, $byPhoto[$id] ?? []);
    }
    return $out;
}

function presentPhoto(array $row, array $tags): array
{
    $filename = (string) $row['filename'];
    $webp = preg_replace('/\.jpe?g$/i', '.webp', $filename) ?? $filename;
    return [
        'id' => (int) $row['id'],
        'filename' => $filename,
        'title' => (string) $row['title'],
        'altText' => (string) $row['alt_text'],
        'caption' => (string) $row['caption'],
        'altMissing' => altTextMissing((string) $row['alt_text']),
        'place' => [
            'id' => (int) $row['place_id'],
            'name' => (string) $row['place_name'],
        ],
        'series' => [
            'id' => (int) $row['series_id'],
            'title' => (string) $row['series_title'],
        ],
        'tags' => $tags,
        'src' => 'media/' . $filename,
        'webp' => 'media/' . $webp,
    ];
}

function listMeta(PDO $pdo): array
{
    $places = [];
    foreach ($pdo->query('SELECT id, name FROM places ORDER BY name') as $row) {
        $places[] = ['id' => (int) $row['id'], 'name' => (string) $row['name']];
    }
    $tags = [];
    foreach ($pdo->query('SELECT id, name FROM tags ORDER BY name') as $row) {
        $tags[] = ['id' => (int) $row['id'], 'name' => (string) $row['name']];
    }
    return ['places' => $places, 'tags' => $tags];
}

function missingAltRows(PDO $pdo): array
{
    $stmt = $pdo->query(
        'SELECT id, filename, title, alt_text FROM photos_missing_alt ORDER BY filename'
    );
    $rows = [];
    foreach ($stmt as $row) {
        $rows[] = [
            'id' => (int) $row['id'],
            'filename' => (string) $row['filename'],
            'title' => (string) $row['title'],
            'altText' => (string) $row['alt_text'],
        ];
    }
    return $rows;
}

function validatePhotoUpdate(PDO $pdo, array $body): array
{
    $errors = [];
    foreach (['title', 'altText', 'caption', 'tagIds'] as $key) {
        if (!array_key_exists($key, $body)) {
            $errors[$key] = 'This field is required.';
        }
    }
    if ($errors !== []) {
        return ['ok' => false, 'errors' => $errors];
    }
    $title = plainText((string) $body['title']);
    $alt = plainText((string) $body['altText']);
    $caption = plainText((string) $body['caption']);
    if ($title === '') {
        $errors['title'] = 'Write a title.';
    } elseif (textLength($title) > 120) {
        $errors['title'] = 'Use at most 120 characters.';
    }
    if (textLength($alt) > 300) {
        $errors['altText'] = 'Use at most 300 characters.';
    }
    if (textLength($caption) > 300) {
        $errors['caption'] = 'Use at most 300 characters.';
    }
    if (!is_array($body['tagIds'])) {
        $errors['tagIds'] = 'Tags must be a list.';
        return ['ok' => false, 'errors' => $errors];
    }
    if (count($body['tagIds']) > 8) {
        $errors['tagIds'] = 'Use at most 8 tags.';
    }
    $tagIds = [];
    foreach ($body['tagIds'] as $tagId) {
        if (!is_int($tagId) && !(is_string($tagId) && ctype_digit($tagId))) {
            $errors['tagIds'] = 'Each tag id must be a number.';
            break;
        }
        $tagIds[] = (int) $tagId;
    }
    $tagIds = array_values(array_unique($tagIds));
    if (!isset($errors['tagIds']) && $tagIds !== []) {
        $marks = implode(', ', array_fill(0, count($tagIds), '?'));
        $stmt = $pdo->prepare("SELECT id FROM tags WHERE id IN ($marks)");
        $stmt->execute($tagIds);
        $found = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
        sort($found);
        $wanted = $tagIds;
        sort($wanted);
        if ($found !== $wanted) {
            $errors['tagIds'] = 'That tag is not in the archive.';
        }
    }
    if ($errors !== []) {
        return ['ok' => false, 'errors' => $errors];
    }
    return [
        'ok' => true,
        'title' => $title,
        'alt' => $alt,
        'caption' => $caption,
        'tagIds' => $tagIds,
    ];
}

function updatePhoto(PDO $pdo, int $id, string $title, string $alt, string $caption, array $tagIds): bool
{
    $exists = $pdo->prepare('SELECT id FROM photos WHERE id = ?');
    $exists->execute([$id]);
    if ($exists->fetch() === false) {
        return false;
    }
    $pdo->beginTransaction();
    try {
        $update = $pdo->prepare(
            'UPDATE photos SET title = ?, alt_text = ?, caption = ? WHERE id = ?'
        );
        $update->execute([$title, $alt, $caption, $id]);
        $delete = $pdo->prepare('DELETE FROM photo_tags WHERE photo_id = ?');
        $delete->execute([$id]);
        $insert = $pdo->prepare('INSERT INTO photo_tags (photo_id, tag_id) VALUES (?, ?)');
        foreach ($tagIds as $tagId) {
            $insert->execute([$id, $tagId]);
        }
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
    return true;
}
