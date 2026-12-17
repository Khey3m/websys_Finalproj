<?php
declare(strict_types=1);

function student_track_pg_connect(): PDO {
    $host = getenv('STUDENT_TRACK_DB_HOST') ?: '127.0.0.1';
    $database = getenv('STUDENT_TRACK_DB_NAME') ?: '';
    $port = (int)(getenv('STUDENT_TRACK_DB_PORT') ?: 5432);
    $ssl = getenv('STUDENT_TRACK_DB_SSLMODE') ?: 'require';
    if (!preg_match('/^[a-zA-Z0-9.:-]+$/', $host) || !preg_match('/^[a-zA-Z0-9_]+$/', $database)
        || $port < 1 || $port > 65535 || !in_array($ssl, ['disable', 'require', 'verify-full'], true)) {
        throw new RuntimeException('Invalid PostgreSQL configuration.');
    }
    $dsn = "pgsql:host=$host;port=$port;dbname=$database;sslmode=$ssl;connect_timeout=10";
    $certificate = getenv('STUDENT_TRACK_DB_SSLROOTCERT');
    if ($certificate) {
        if (str_contains($certificate, ';') || !is_file($certificate)) throw new RuntimeException('Invalid certificate path.');
        $dsn .= ';sslrootcert=' . $certificate;
    }
    $pdo = new PDO($dsn, getenv('STUDENT_TRACK_DB_USER') ?: '', getenv('STUDENT_TRACK_DB_PASSWORD') ?: '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    // A private schema avoids exposing PHP account/document tables through the Data API.
    // Use Supabase's SESSION pooler: this setting must survive for the connection.
    $pdo->exec('SET search_path TO student_track');
    $pdo->exec("SET statement_timeout TO '15s'");
    return $pdo;
}

final class StudentTrackPgResult {
    public readonly int $num_rows;
    private int $position = 0;
    public function __construct(private array $rows) { $this->num_rows = count($rows); }
    public function fetch_assoc(): ?array { return $this->rows[$this->position++] ?? null; }
    public function fetch_row(): ?array { $row = $this->fetch_assoc(); return $row === null ? null : array_values($row); }
    public function free(): void { $this->rows = []; }
}

final class StudentTrackPgStatement {
    private array $values = [];
    public function __construct(private PDOStatement $statement) {}
    // Preserve the existing pages' bound-reference behavior, including seed loops.
    public function bind_param(string $types, mixed &...$values): bool { $this->values = &$values; return true; }
    public function execute(): bool { return $this->statement->execute(array_values($this->values)); }
    public function get_result(): StudentTrackPgResult { return new StudentTrackPgResult($this->statement->fetchAll()); }
    public function close(): void { $this->statement->closeCursor(); }
}

final class StudentTrackPgConnection {
    public function __construct(public readonly PDO $pdo) {}
    public function prepare(string $sql): StudentTrackPgStatement {
        // All identifiers are authored by the application, with sort fields allowlisted.
        $sql = str_replace('`status`', '"status"', $sql);
        $sql = preg_replace('/\bLIKE\b/', 'ILIKE', $sql);
        return new StudentTrackPgStatement($this->pdo->prepare($sql));
    }
    public function query(string $sql): StudentTrackPgResult { return new StudentTrackPgResult($this->pdo->query($sql)->fetchAll()); }
    public function multi_query(string $sql): bool { $this->pdo->exec($sql); return true; }
    public function store_result(): false { return false; }
    public function more_results(): bool { return false; }
    public function next_result(): bool { return false; }
    public function begin_transaction(): bool { return $this->pdo->beginTransaction(); }
    public function commit(): bool { return $this->pdo->commit(); }
    public function rollback(): bool { return $this->pdo->rollBack(); }
}

final class StudentTrackPgSessions implements SessionHandlerInterface, SessionUpdateTimestampHandlerInterface {
    private const TTL = 1800;
    public function __construct(private PDO $pdo) {}
    private function key(string $id): string { return hash('sha256', $id); }
    public function open(string $path, string $name): bool { return true; }
    public function close(): bool { if ($this->pdo->inTransaction()) $this->pdo->commit(); return true; }
    public function read(string $id): string|false {
        $this->pdo->beginTransaction();
        $query = $this->pdo->prepare("INSERT INTO sessions(id_hash,payload,expires_at) VALUES(?,'',?) ON CONFLICT DO NOTHING");
        $query->execute([$this->key($id), time() + self::TTL]);
        $query = $this->pdo->prepare('SELECT payload,expires_at FROM sessions WHERE id_hash=? FOR UPDATE');
        $query->execute([$this->key($id)]);
        $row = $query->fetch();
        return $row && (int)$row['expires_at'] > time() ? $row['payload'] : '';
    }
    public function write(string $id, string $data): bool {
        if (strlen($data) > 65536) return false;
        $query = $this->pdo->prepare('INSERT INTO sessions(id_hash,payload,expires_at) VALUES(?,?,?) ON CONFLICT(id_hash) DO UPDATE SET payload=EXCLUDED.payload,expires_at=EXCLUDED.expires_at');
        $query->execute([$this->key($id), $data, time() + self::TTL]);
        return $this->close();
    }
    public function destroy(string $id): bool {
        $query = $this->pdo->prepare('DELETE FROM sessions WHERE id_hash=?');
        $query->execute([$this->key($id)]);
        return $this->close();
    }
    public function gc(int $max_lifetime): int|false {
        $query = $this->pdo->prepare('DELETE FROM sessions WHERE expires_at<?');
        $query->execute([time()]);
        return $query->rowCount();
    }
    public function validateId(string $id): bool {
        $query = $this->pdo->prepare('SELECT 1 FROM sessions WHERE id_hash=? AND expires_at>?');
        $query->execute([$this->key($id), time()]);
        return $query->fetchColumn() !== false;
    }
    public function updateTimestamp(string $id, string $data): bool { return $this->write($id, $data); }
}
