<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__.'/../backend/src/payments.php';
$db=database(); ensureBillingAddressColumns($db); $users=[]; $courses=[];
$billingAddress=[
    'billing_address_line1'=>'12 Test Street',
    'billing_address_line2'=>'Suite 4',
    'billing_city'=>'Kuala Lumpur',
    'billing_state'=>'Wilayah Persekutuan',
    'billing_postcode'=>'50000',
    'billing_country'=>'Malaysia',
];
$expectedBillingAddress = array_map('strtoupper', $billingAddress);
try {
    $tag=bin2hex(random_bytes(6));
    $q=$db->prepare("INSERT INTO courses (code,title,price,currency,status) VALUES (?, 'Payment test fixture', 12.34, 'MYR', 'draft')");
    $q->execute(['PAY-TEST-'.$tag]); $courseId=(int)$db->lastInsertId(); $courses[]=$courseId;
    foreach (demoPaymentOptions() as $method=>$providers) {
        $q=$db->prepare('INSERT INTO users (name,username,password_hash) VALUES (?,?,?)');
        $q->execute(['Payment test fixture','payment-test-'.$tag.'-'.$method,password_hash(bin2hex(random_bytes(8)),PASSWORD_DEFAULT)]);
        $userId=(int)$db->lastInsertId(); $users[]=$userId;
        try { completeDemoPayment($db,$userId,$courseId,$method,$providers[0]); throw new LogicException('Draft course accepted'); } catch (RuntimeException $e) {}
        $db->prepare("UPDATE courses SET status='published' WHERE id=?")->execute([$courseId]);
        $reference=completeDemoPayment($db,$userId,$courseId,$method,$providers[0],null,$billingAddress);
        if(completeDemoPayment($db,$userId,$courseId,$method,$providers[0])!==$reference) throw new LogicException('Duplicate payment');
        $q=$db->prepare('SELECT amount, method FROM demo_payments WHERE user_id=? AND course_id=?');$q->execute([$userId,$courseId]);$row=$q->fetch();
        if($row['amount']!=='12.34'||$row['method']!==$method) throw new LogicException('Payment mismatch');
        $q=$db->prepare('SELECT billing_address_line1,billing_address_line2,billing_city,billing_state,billing_postcode,billing_country FROM users WHERE id=?');$q->execute([$userId]);$savedAddress=$q->fetch();
        if($savedAddress !== $expectedBillingAddress) throw new LogicException('Billing address was not saved in uppercase with the payment');
        $q=$db->prepare('SELECT COUNT(*) FROM enrollments WHERE user_id=? AND course_id=?');$q->execute([$userId,$courseId]);
        if((int)$q->fetchColumn()!==1) throw new LogicException('Enrollment missing');
        $db->prepare("UPDATE courses SET status='draft' WHERE id=?")->execute([$courseId]);
    }
    $db->prepare("UPDATE courses SET status='published' WHERE id=?")->execute([$courseId]);
    $q=$db->prepare('INSERT INTO users (name,username,password_hash) VALUES (?,?,?)');
    $q->execute(['Nested payment fixture','payment-nested-test-'.$tag,password_hash(bin2hex(random_bytes(8)),PASSWORD_DEFAULT)]);
    $nestedUserId=(int)$db->lastInsertId(); $users[]=$nestedUserId;
    $db->beginTransaction();
    completeDemoPayment($db,$nestedUserId,$courseId,'fpx','Maybank');
    if(!$db->inTransaction()) throw new LogicException('Payment helper committed its caller transaction');
    $db->rollBack();
    $q=$db->prepare('SELECT COUNT(*) FROM demo_payments WHERE user_id=?');$q->execute([$nestedUserId]);
    if((int)$q->fetchColumn()!==0) throw new LogicException('Caller rollback did not revert payment');
    $q=$db->prepare('SELECT COUNT(*) FROM enrollments WHERE user_id=?');$q->execute([$nestedUserId]);
    if((int)$q->fetchColumn()!==0) throw new LogicException('Caller rollback did not revert enrollment');
    $db->prepare("UPDATE courses SET status='draft' WHERE id=?")->execute([$courseId]);
    $db->prepare("UPDATE courses SET status='published', prerequisite_course_id=? WHERE id=?")->execute([$courseId,$courseId]);
    try {completeDemoPayment($db,$users[0],$courseId,'fpx','Maybank');throw new LogicException('Prerequisite bypass');}catch(RuntimeException $e){}
    try {completeDemoPayment($db,$users[0],$courseId,'card','Maybank');throw new LogicException('Invalid provider accepted');}catch(RuntimeException $e){}

    $db->prepare('UPDATE courses SET prerequisite_course_id=NULL WHERE id=?')->execute([$courseId]);
    $q=$db->prepare("INSERT INTO courses (code,title,price,currency,status) VALUES (?, 'Cart payment test fixture 2', 20.00, 'MYR', 'published')");
    $q->execute(['PAY-CART-TEST-'.$tag]); $secondCourseId=(int)$db->lastInsertId(); $courses[]=$secondCourseId;
    $q=$db->prepare('INSERT INTO users (name,username,password_hash) VALUES (?,?,?)');
    $q->execute(['Cart payment fixture','payment-cart-test-'.$tag,password_hash(bin2hex(random_bytes(8)),PASSWORD_DEFAULT)]);
    $cartUserId=(int)$db->lastInsertId(); $users[]=$cartUserId;
    $references=completeDemoCartPayment($db,$cartUserId,[$courseId=>null,$secondCourseId=>null],'fpx','Maybank',$billingAddress);
    if(count($references)!==2) throw new LogicException('Cart payment did not return references for both courses');
    $q=$db->prepare('SELECT COUNT(*) FROM demo_payments WHERE user_id=?');$q->execute([$cartUserId]);
    if((int)$q->fetchColumn()!==2) throw new LogicException('Cart payment records missing');
    $q=$db->prepare('SELECT COUNT(*) FROM enrollments WHERE user_id=?');$q->execute([$cartUserId]);
    if((int)$q->fetchColumn()!==2) throw new LogicException('Cart enrollments missing');
    $q=$db->prepare('SELECT billing_address_line1,billing_address_line2,billing_city,billing_state,billing_postcode,billing_country FROM users WHERE id=?');$q->execute([$cartUserId]);
    if($q->fetch() !== $expectedBillingAddress) throw new LogicException('Cart payment did not save the billing address in uppercase');

    $q=$db->prepare('INSERT INTO users (name,username,password_hash) VALUES (?,?,?)');
    $q->execute(['Failed cart fixture','payment-cart-fail-test-'.$tag,password_hash(bin2hex(random_bytes(8)),PASSWORD_DEFAULT)]);
    $failedCartUserId=(int)$db->lastInsertId(); $users[]=$failedCartUserId;
    try { completeDemoCartPayment($db,$failedCartUserId,[$courseId=>null,999999999=>null],'fpx','Maybank',$billingAddress); throw new LogicException('Invalid cart course accepted'); } catch(RuntimeException $e) {}
    $q=$db->prepare('SELECT COUNT(*) FROM demo_payments WHERE user_id=?');$q->execute([$failedCartUserId]);
    if((int)$q->fetchColumn()!==0) throw new LogicException('Failed cart payment left a partial payment');
    $q=$db->prepare('SELECT COUNT(*) FROM enrollments WHERE user_id=?');$q->execute([$failedCartUserId]);
    if((int)$q->fetchColumn()!==0) throw new LogicException('Failed cart payment left a partial enrollment');
    $q=$db->prepare('SELECT billing_address_line1 FROM users WHERE id=?');$q->execute([$failedCartUserId]);
    if($q->fetchColumn() !== null) throw new LogicException('Failed cart payment persisted a billing address');
    echo "Passed: FPX, card, e-wallet, persisted amounts and billing addresses, enrollment, repeated submissions, draft course, prerequisites, provider validation and atomic multi-course cart payment.\n";
} finally {
    if($db->inTransaction())$db->rollBack();
    foreach($users as $userId){$db->prepare('DELETE FROM demo_payments WHERE user_id=?')->execute([$userId]);$db->prepare('DELETE FROM enrollments WHERE user_id=?')->execute([$userId]);$db->prepare('DELETE FROM users WHERE id=?')->execute([$userId]);}
    foreach($courses as $courseId){$db->prepare('UPDATE courses SET prerequisite_course_id=NULL WHERE id=?')->execute([$courseId]);$db->prepare('DELETE FROM courses WHERE id=?')->execute([$courseId]);}
}
