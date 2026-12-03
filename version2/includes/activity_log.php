<?php

function record_role_activity($conn, $userId, $roleId, $action, $entityType, $entityId, $details = null)
{
    $stmt = $conn->prepare(
        'INSERT INTO nhat_ky_hoat_dong
            (ma_nguoi_dung, ma_vai_tro, hanh_dong, loai_doi_tuong, ma_doi_tuong, chi_tiet)
         VALUES (:user_id, :role_id, :action, :entity_type, :entity_id, :details)'
    );
    $stmt->execute([
        ':user_id' => (string) $userId,
        ':role_id' => (string) $roleId,
        ':action' => (string) $action,
        ':entity_type' => (string) $entityType,
        ':entity_id' => $entityId === null ? null : (string) $entityId,
        ':details' => $details === null ? null : (string) $details,
    ]);
}
