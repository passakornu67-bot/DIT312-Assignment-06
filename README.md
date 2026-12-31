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

## DIT312 Final · Jenkins CI/CD

1. สร้าง Pipeline จาก SCM เลือก Git, repository นี้, branch `*/main` และ Script Path `Jenkinsfile`
2. ให้ Jenkins agent ที่ได้รับอนุญาตเข้าถึง Docker บน Ubuntu VM และเพิ่ม Credentials ชนิด Secret File โดยใช้ ID `equipment-loans-compose-env` ไฟล์ใช้คีย์เดียวกับ `.env.example` สำหรับ Volume ของ CI
3. กด Build Now ครั้งแรกเพื่อสร้างเวอร์ชันเริ่มต้นและเปิด SCM polling ตรวจ `main` ทุกหนึ่งนาที พอร์ต 8084 และ 8890 ต้องว่างก่อน deploy
4. เปิดหน้าเว็บบน VM ที่ `http://127.0.0.1:8084/` จากนั้นเปลี่ยนหัวข้อทะเบียนอุปกรณ์ใน `src/app.php` ทำ staging, commit และ push
5. ตรวจว่า Jenkins เริ่มจาก SCM change และผ่าน Build, Deploy และ Verify
6. บน VM เข้าโฟลเดอร์ที่มีไฟล์ Compose แล้วรัน `sudo docker compose -p equipment-loans-ci-6703492 ps` จากนั้นรีเฟรชเว็บเพื่อดูหัวข้อใหม่

Pipeline ใช้ชื่อ Compose project คงที่เพื่อรักษา Volume ของ CI ระหว่าง deploy
