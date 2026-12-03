<?php
function next_auto_code(PDO $conn, $entity)
{
    $formats = [
        'product_category' => ['prefix' => 'LSP', 'width' => 2],
        'material_type' => ['prefix' => 'LVT', 'width' => 2],
        'product' => ['prefix' => 'SP', 'width' => 3],
        'material' => ['prefix' => 'VTU', 'width' => 3],
    ];

    if (!isset($formats[$entity])) {
        throw new InvalidArgumentException('Đối tượng cần cấp mã không hợp lệ.');
    }

    $stmt = $conn->prepare(
        'UPDATE ma_tu_dong
         SET so_cuoi = LAST_INSERT_ID(so_cuoi + 1)
         WHERE loai_doi_tuong = :entity'
    );
    $stmt->execute([':entity' => $entity]);

    if ($stmt->rowCount() !== 1) {
        throw new PDOException('Không tìm thấy bộ đếm mã. Hãy chạy migration 20261204_auto_codes.sql.');
    }

    $number = (int) $conn->query('SELECT LAST_INSERT_ID()')->fetchColumn();
    return $formats[$entity]['prefix'] . str_pad((string) $number, $formats[$entity]['width'], '0', STR_PAD_LEFT);
}
