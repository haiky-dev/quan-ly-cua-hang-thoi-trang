-- Chạy trong phpMyAdmin (tab SQL) để test chọn size/màu (SR-4.1, SR-4.2)
-- Cột size/color là VARCHAR(20)/VARCHAR(30): nhập nhiều giá trị cách nhau bằng dấu phẩy thì trang chi tiết sẽ cho chọn.
-- (size tối đa 20 ký tự, ví dụ: 'S,M,L,XL' là ổn)

UPDATE products SET size = 'S,M,L,XL', color = 'Đen,Trắng,Xám' WHERE name = 'Áo thun basic cổ tròn';
UPDATE products SET size = 'S,M,L',    color = 'Trắng,Xanh'    WHERE name = 'Áo sơ mi trắng oxford';
UPDATE products SET size = '28,29,30,31', color = 'Xanh đậm'   WHERE name = 'Quần jeans ống suông';

-- Sản phẩm tồn kho 5 để test TC_42_02 (thêm 6 cái -> báo lỗi)
UPDATE products SET stock = 5 WHERE name = 'Áo khoác denim';
