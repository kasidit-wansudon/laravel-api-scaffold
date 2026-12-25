<?php

// The rules this project uses. A rule that is missing here falls back to English, so add yours.

return [
    'required' => 'กรุณากรอก:attribute',
    'string' => ':attributeต้องเป็นข้อความ',
    'email' => ':attributeต้องเป็นอีเมลที่ถูกต้อง',
    'unique' => ':attributeนี้ถูกใช้แล้ว',
    'boolean' => ':attributeต้องเป็นจริงหรือเท็จ',
    'integer' => ':attributeต้องเป็นจำนวนเต็ม',
    'in' => ':attributeที่เลือกไม่ถูกต้อง',
    'timezone' => ':attributeต้องเป็นเขตเวลาที่ถูกต้อง',
    'min' => [
        'numeric' => ':attributeต้องไม่น้อยกว่า :min',
        'string' => ':attributeต้องมีอย่างน้อย :min ตัวอักษร',
    ],
    'max' => [
        'numeric' => ':attributeต้องไม่เกิน :max',
        'string' => ':attributeต้องไม่เกิน :max ตัวอักษร',
    ],
    'attributes' => [
        'name' => 'ชื่อ',
        'email' => 'อีเมล',
        'password' => 'รหัสผ่าน',
        'token' => 'โทเคน',
        'device_name' => 'ชื่ออุปกรณ์',
        'timezone' => 'เขตเวลา',
        'locale' => 'ภาษา',
        'is_active' => 'สถานะการใช้งาน',
        'is_admin' => 'สิทธิ์ผู้ดูแล',
        'page' => 'หน้า',
        'per_page' => 'จำนวนต่อหน้า',
        'pagination' => 'รูปแบบการแบ่งหน้า',
    ],
];
