<?php
declare(strict_types=1);

function student_documents_list($connection, int $studentId, int $userId): array {
    if ($connection instanceof StudentTrackPgConnection) {
        $query = $connection->pdo->prepare("SELECT d.filename AS name,octet_length(d.content) AS size,to_char(d.created_at,'Mon DD, YYYY') AS date FROM documents d JOIN students s ON s.id=d.student_id WHERE s.id=? AND s.user_id=? ORDER BY d.id");
        $query->execute([$studentId,$userId]);
        return $query->fetchAll();
    }
    $directory = private_documents_path($studentId);
    $result = [];
    foreach (is_dir($directory) ? scandir($directory) : [] as $file) {
        if ($file !== '.' && $file !== '..' && is_file($directory . '/' . $file)) {
            $result[] = ['name'=>$file,'size'=>filesize($directory . '/' . $file),'date'=>date('M d, Y',filemtime($directory . '/' . $file))];
        }
    }
    return $result;
}

function student_document_store($connection, int $studentId, int $userId, string $filename, string $temporary): bool {
    if ($connection instanceof StudentTrackPgConnection) {
        $content = file_get_contents($temporary);
        if ($content === false || strlen($content) > 5*1024*1024) return false;
        $query = $connection->pdo->prepare("INSERT INTO documents(student_id,filename,content) SELECT id,?,decode(?,'base64') FROM students WHERE id=? AND user_id=? RETURNING id");
        $query->execute([$filename,base64_encode($content),$studentId,$userId]);
        return $query->fetchColumn() !== false;
    }
    $directory = private_documents_path($studentId);
    if (!is_dir($directory) && !mkdir($directory,0755,true)) return false;
    return move_uploaded_file($temporary,$directory . '/' . $filename);
}

function student_document_read($connection, int $studentId, int $userId, string $filename): string|false {
    if ($connection instanceof StudentTrackPgConnection) {
        $query = $connection->pdo->prepare("SELECT encode(d.content,'base64') FROM documents d JOIN students s ON s.id=d.student_id WHERE s.id=? AND s.user_id=? AND d.filename=?");
        $query->execute([$studentId,$userId,$filename]);
        $value = $query->fetchColumn();
        return $value === false ? false : base64_decode($value,true);
    }
    $directory = realpath(private_documents_path($studentId));
    $file = realpath(private_documents_path($studentId) . '/' . $filename);
    if ($directory === false || $file === false || !str_starts_with($file,$directory . DIRECTORY_SEPARATOR) || !is_file($file)) return false;
    return file_get_contents($file);
}

function student_document_delete($connection, int $studentId, int $userId, string $filename): bool {
    if ($connection instanceof StudentTrackPgConnection) {
        $query = $connection->pdo->prepare('DELETE FROM documents WHERE student_id IN(SELECT id FROM students WHERE id=? AND user_id=?) AND filename=?');
        $query->execute([$studentId,$userId,$filename]);
        return $query->rowCount() === 1;
    }
    $directory = realpath(private_documents_path($studentId));
    $file = realpath(private_documents_path($studentId) . '/' . $filename);
    return $directory !== false && $file !== false && str_starts_with($file,$directory . DIRECTORY_SEPARATOR) && is_file($file) && unlink($file);
}
