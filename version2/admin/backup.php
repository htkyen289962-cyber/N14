<?php
require_once 'require_admin.php';
require_once '../config/database.php';

function backup_write($stream, $content)
{
    $offset = 0;
    $length = strlen($content);
    while ($offset < $length) {
        $written = fwrite($stream, substr($content, $offset));
        if ($written === false || $written === 0) {
            throw new RuntimeException('Không thể ghi dữ liệu sao lưu.');
        }
        $offset += $written;
    }
}

$backupFile = fopen('php://temp/maxmemory:5242880', 'w+b');
if ($backupFile === false) {
    http_response_code(500);
    exit('Không thể tạo tệp sao lưu.');
}

try {
    $tables = $conn->query(
        "SELECT TABLE_NAME
         FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = 'BASE TABLE'
         ORDER BY TABLE_NAME"
    )->fetchAll(PDO::FETCH_COLUMN);
    $foreignKeys = $conn->query(
        'SELECT TABLE_NAME, REFERENCED_TABLE_NAME
         FROM information_schema.KEY_COLUMN_USAGE
         WHERE TABLE_SCHEMA = DATABASE() AND REFERENCED_TABLE_NAME IS NOT NULL'
    )->fetchAll(PDO::FETCH_ASSOC);
    $databaseName = (string) $conn->query('SELECT DATABASE()')->fetchColumn();
    $quotedDatabaseName = '`' . str_replace('`', '``', $databaseName) . '`';
    $tableSet = array_fill_keys($tables, true);
    $dependencies = [];
    foreach ($foreignKeys as $foreignKey) {
        $dependencies[$foreignKey['TABLE_NAME']][] = $foreignKey['REFERENCED_TABLE_NAME'];
    }
    $orderedTables = [];
    $createdTables = [];
    while (count($orderedTables) < count($tables)) {
        $addedTable = false;
        foreach ($tables as $tableName) {
            if (isset($createdTables[$tableName])) {
                continue;
            }
            $ready = true;
            foreach ($dependencies[$tableName] ?? [] as $referencedTable) {
                if (isset($tableSet[$referencedTable]) && !isset($createdTables[$referencedTable])) {
                    $ready = false;
                    break;
                }
            }
            if ($ready) {
                $orderedTables[] = $tableName;
                $createdTables[$tableName] = true;
                $addedTable = true;
            }
        }
        if (!$addedTable) {
            throw new RuntimeException('Không thể sắp xếp các bảng có quan hệ khóa ngoại.');
        }
    }

    backup_write($backupFile, "-- Sao lưu cơ sở dữ liệu được tạo lúc " . date('Y-m-d H:i:s') . "\n");
    backup_write($backupFile, 'CREATE DATABASE IF NOT EXISTS ' . $quotedDatabaseName . ";\nUSE " . $quotedDatabaseName . ";\n");
    backup_write($backupFile, "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n");

    foreach ($orderedTables as $tableName) {
        $table = '`' . str_replace('`', '``', $tableName) . '`';
        $createRow = $conn->query('SHOW CREATE TABLE ' . $table)->fetch(PDO::FETCH_ASSOC);
        $createSql = $createRow['Create Table'] ?? null;
        if (!is_string($createSql)) {
            throw new RuntimeException('Không đọc được cấu trúc bảng ' . $tableName . '.');
        }

        backup_write($backupFile, "\nDROP TABLE IF EXISTS " . $table . ";\n" . $createSql . ";\n");
    }

    foreach ($orderedTables as $tableName) {
        $table = '`' . str_replace('`', '``', $tableName) . '`';
        $columnRows = $conn->query('SHOW COLUMNS FROM ' . $table)->fetchAll(PDO::FETCH_ASSOC);
        $columns = [];
        $binaryColumns = [];
        foreach ($columnRows as $column) {
            if (stripos((string) $column['Extra'], 'generated') !== false) {
                continue;
            }
            $columns[] = $column['Field'];
            if (preg_match('/^(binary|varbinary|tinyblob|blob|mediumblob|longblob)\b/i', (string) $column['Type'])) {
                $binaryColumns[$column['Field']] = true;
            }
        }
        if (!$columns) {
            continue;
        }

        $columnList = implode(', ', array_map(function ($columnName) {
            return '`' . str_replace('`', '``', $columnName) . '`';
        }, $columns));
        $rows = $conn->query('SELECT ' . $columnList . ' FROM ' . $table);
        while ($row = $rows->fetch(PDO::FETCH_ASSOC)) {
            $values = [];
            foreach ($columns as $columnName) {
                $value = $row[$columnName];
                if ($value === null) {
                    $values[] = 'NULL';
                } elseif (isset($binaryColumns[$columnName])) {
                    if (is_resource($value)) {
                        $value = stream_get_contents($value);
                    }
                    if ($value === false) {
                        throw new RuntimeException('Không thể đọc dữ liệu nhị phân trong bảng ' . $tableName . '.');
                    }
                    $values[] = '0x' . bin2hex($value);
                } else {
                    $quotedValue = $conn->quote((string) $value);
                    if ($quotedValue === false) {
                        throw new RuntimeException('Không thể mã hóa dữ liệu bảng ' . $tableName . '.');
                    }
                    $values[] = $quotedValue;
                }
            }
            backup_write($backupFile, 'INSERT INTO ' . $table . ' (' . $columnList . ') VALUES (' . implode(', ', $values) . ");\n");
        }
    }

    backup_write($backupFile, "\nSET FOREIGN_KEY_CHECKS=1;\n");
    rewind($backupFile);
    header('Content-Type: application/sql; charset=utf-8');
    header('Content-Disposition: attachment; filename="htqlsx_backup_' . date('Ymd_His') . '.sql"');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    fpassthru($backupFile);
} catch (PDOException $exception) {
    error_log('Admin database backup error: ' . $exception->getMessage());
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Không thể tạo bản sao lưu cơ sở dữ liệu.';
} catch (RuntimeException $exception) {
    error_log('Admin database backup error: ' . $exception->getMessage());
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Không thể tạo bản sao lưu cơ sở dữ liệu.';
}

fclose($backupFile);
