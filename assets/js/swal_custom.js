// ------------------------------------------------------------------
// SweetAlert2 ฟังก์ชันกลางสำหรับใช้ทุกหน้า
// ------------------------------------------------------------------

// แจ้งเตือนสำเร็จ
function alertSuccess(message = "ทำรายการสำเร็จ") {
    Swal.fire({
        icon: "success",
        title: "สำเร็จ!",
        text: message,
        confirmButtonText: "ตกลง"
    });
}

// แจ้งเตือนผิดพลาด
function alertError(message = "เกิดข้อผิดพลาด") {
    Swal.fire({
        icon: "error",
        title: "ผิดพลาด!",
        text: message,
        confirmButtonText: "ตกลง"
    });
}

// ยืนยันก่อนบันทึกข้อมูล
function confirmSave(callback) {
    Swal.fire({
        title: "ยืนยันการบันทึก?",
        text: "คุณต้องการบันทึกข้อมูลนี้หรือไม่",
        icon: "question",
        showCancelButton: true,
        confirmButtonText: "บันทึก",
        cancelButtonText: "ยกเลิก"
    }).then((result) => {
        if (result.isConfirmed && typeof callback === "function") {
            callback(); // เรียกฟังก์ชันจริงตอนผู้ใช้ยืนยัน
        }
    });
}

// ยืนยันก่อนลบ
function confirmDelete(callback) {
    Swal.fire({
        title: "ยืนยันการลบ?",
        text: "ลบแล้วไม่สามารถกู้คืนได้!",
        icon: "warning",
        showCancelButton: true,
        confirmButtonText: "ลบ",
        cancelButtonText: "ยกเลิก"
    }).then((result) => {
        if (result.isConfirmed && typeof callback === "function") {
            callback();
        }
    });
}
