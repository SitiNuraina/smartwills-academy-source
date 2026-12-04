# CSPS external checkout

Register opens `signup.php?id=<CSPS course ID>`. Account registration creates
a pending checkout, without enrolling the account. Continue Payment opens:

https://app.mysmartwills.com/course/checkout.php?id=TE84AWNHC95TMY2W

Pending accounts authenticate into the payment reminder only. Learning remains
blocked on the server. Returning from MySmartWills does not prove payment.

No verified webhook/API contract is configured. Until the provider supplies one,
an operator must verify the actual payment and the matching Academy account email,
then run from the project directory:

```powershell
C:\xampp\php\php.exe backend/bin/confirm-external-payment.php learner@example.com VERIFIED_RECEIPT_REFERENCE
```

This records the unique external receipt reference, enrolls CSPS and clears the
pending restriction in one transaction. Subsequent login opens My Learning.
Do not run this based solely on a checkout visit or a user-supplied success URL.
The command cannot be invoked through a browser.
