-- Keep approval updates while disabling Admin create/delete on production workflows.
UPDATE phan_quyen
SET quyen_c = 0, quyen_r = 1, quyen_u = 1, quyen_d = 0
WHERE ma_vai_tro = 'VT01' AND ma_cn IN ('CN06', 'CN07', 'CN08', 'CN09');

UPDATE phan_quyen
SET quyen_c = 0, quyen_r = 1, quyen_u = 0, quyen_d = 0
WHERE ma_vai_tro = 'VT01' AND ma_cn = 'CN10';
