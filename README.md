# DIT312 Assignment 06 · ระบบทะเบียนยืมอุปกรณ์

รหัสนักศึกษา 6703492

ระบบสำหรับห้องปฏิบัติการที่ต้องการเก็บทะเบียนอุปกรณ์และประวัติการยืม เพิ่ม ดู แก้ไข และลบได้ทั้งสองรายการ ฟอร์มยืมเลือกอุปกรณ์จากทะเบียนและตรวจว่ากำหนดคืนอยู่หลังเวลารับอุปกรณ์

## เริ่มใช้งาน

ต้องมี Docker Engine และ Docker Compose v2 เปิด Terminal ในโฟลเดอร์โปรเจกต์

```bash
cp .env.example .env
```

แก้ค่า `MYSQL_PASSWORD` และ `MYSQL_ROOT_PASSWORD` ใน `.env` ให้เป็นรหัสผ่านคนละค่า จากนั้นรัน

```bash
sudo docker compose up -d --build --wait
sudo docker compose ps
```

- เปิดแอปที่ <http://localhost:8084>
- เปิด phpMyAdmin ที่ <http://localhost:8890> และล็อกอินด้วย `MYSQL_USER` กับ `MYSQL_PASSWORD`
- ทั้งสองพอร์ตเปิดเฉพาะบนเครื่องที่รัน Compose

## ฐานข้อมูล

- `equipment` เก็บชื่ออุปกรณ์ จุดจัดเก็บ และมูลค่าทดแทน
- `loans` เก็บผู้ยืม วัตถุประสงค์ เวลารับ และกำหนดคืน
- `loans.equipment_id` อ้างอิง `equipment.id` อุปกรณ์ที่ยังมีรายการยืมจะลบไม่ได้
- MySQL โหลดข้อมูลตัวอย่างจาก `sql/init.sql` เมื่อสร้างฐานข้อมูลครั้งแรก และจัดเก็บข้อมูลบน Volume `mysql_data`

ทดสอบการเก็บข้อมูลโดยเพิ่มอุปกรณ์แล้วรัน `sudo docker compose down` ตามด้วย `sudo docker compose up -d --wait` จากนั้นตรวจว่ารายการยังอยู่
