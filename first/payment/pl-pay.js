/* Issue 20: choose how to pay - "Scan UPI QR" (Google Pay, PhonePe, Paytm, BHIM, any UPI app) or Razorpay online checkout.
   Usage, right after the server created the order:
     PLPay.open(order, { post: (action, data) => Promise<json>, checkout: () => rz.open(), onPaid: (info) => {...}, color: "#07579D" });
   The QR is verified on the server (Razorpay) - this file only shows it and asks the server for the status every few seconds. */
(function () {
  if (window.PLPay) return;
  var css = ".plpay-bg{position:fixed;inset:0;background:rgba(6,29,52,.55);z-index:99999;display:flex;align-items:center;justify-content:center;padding:14px;font-family:Inter,Segoe UI,Roboto,Arial,sans-serif}" +
    ".plpay{background:#fff;border-radius:18px;width:100%;max-width:400px;max-height:94vh;overflow:auto;box-shadow:0 30px 70px rgba(0,0,0,.3);position:relative;color:#0f2742}" +
    ".plpay-h{padding:18px 20px 6px}.plpay-h h3{margin:0;font-size:19px;font-weight:800}.plpay-h p{margin:4px 0 0;color:#5b6b7b;font-size:14px}" +
    ".plpay-x{position:absolute;right:10px;top:10px;width:34px;height:34px;border-radius:50%;border:0;background:#eef3f8;color:#0f2742;font-size:18px;cursor:pointer}" +
    ".plpay-b{padding:12px 20px 20px}.plpay-amt{font-size:28px;font-weight:800;color:var(--plpay,#07579D);margin:2px 0 12px}" +
    ".plpay-opt{display:flex;gap:12px;align-items:center;width:100%;text-align:left;border:1.5px solid #dbe6f0;background:#fff;border-radius:14px;padding:14px;margin:0 0 10px;cursor:pointer;font:inherit;color:inherit}" +
    ".plpay-opt:hover{border-color:var(--plpay,#07579D);background:#f5f9fd}.plpay-opt i{flex:none;width:42px;height:42px;border-radius:12px;display:grid;place-items:center;font-size:19px;background:#eef5fc;color:var(--plpay,#07579D)}" +
    ".plpay-opt b{display:block;font-size:15px}.plpay-opt small{display:block;color:#5b6b7b;font-size:12.5px;margin-top:2px}" +
    ".plpay-qr{display:block;width:240px;max-width:100%;margin:4px auto 8px;border-radius:12px;border:1px solid #e3ebf3}" +
    ".plpay-apps{display:flex;justify-content:center;flex-wrap:wrap;gap:6px;margin:0 0 10px}.plpay-apps span{font-size:12px;font-weight:700;background:#f1f5f9;border-radius:20px;padding:4px 10px;color:#334155}" +
    ".plpay-wait{display:flex;align-items:center;justify-content:center;gap:8px;color:#5b6b7b;font-size:14px;margin:6px 0}.plpay-spin{width:16px;height:16px;border:2px solid #cbd5e1;border-top-color:var(--plpay,#07579D);border-radius:50%;animation:plspin 1s linear infinite}" +
    "@keyframes plspin{to{transform:rotate(360deg)}}.plpay-t{text-align:center;font-size:13px;color:#5b6b7b}.plpay-err{background:#fdecef;color:#a1173b;border-radius:10px;padding:10px 12px;font-size:14px;margin:8px 0}" +
    ".plpay *{box-sizing:border-box}.plpay-btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;width:100%;border:0;border-radius:12px;background:var(--plpay,#07579D);color:#fff;font-weight:700;font-size:15px;padding:12px;cursor:pointer;margin-top:8px;text-decoration:none}" +
    ".plpay-btn.ghost{background:#eef3f8;color:#0f2742}.plpay-ok{text-align:center}.plpay-ok .big{width:64px;height:64px;border-radius:50%;background:#e8f8ef;color:#1a9b57;display:grid;place-items:center;font-size:30px;margin:6px auto 10px}" +
    ".plpay-kv{background:#f6f9fc;border-radius:12px;padding:10px 14px;margin:10px 0;text-align:left;font-size:14px}.plpay-kv div{display:flex;justify-content:space-between;gap:10px;padding:4px 0}.plpay-kv span{color:#5b6b7b}";
  function money(n) { return "₹" + Number(n || 0).toLocaleString("en-IN", { maximumFractionDigits: 2 }); }
  function esc(s) { return String(s == null ? "" : s).replace(/[&<>"']/g, function (c) { return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]; }); }

  function open(order, o) {
    o = o || {};
    if (!order || !order.qr_enabled || !order.transaction_id) { o.checkout(); return; }
    if (!document.getElementById("plpay-css")) { var st = document.createElement("style"); st.id = "plpay-css"; st.textContent = css; document.head.appendChild(st); }
    var bg = document.createElement("div"); bg.className = "plpay-bg"; bg.style.setProperty("--plpay", o.color || "#07579D");
    bg.innerHTML = "<div class='plpay' role='dialog' aria-modal='true' aria-label='Choose how to pay'><button class='plpay-x' aria-label='Close'>&times;</button><div class='plpay-in'></div></div>";
    document.body.appendChild(bg);
    var box = bg.querySelector(".plpay-in"), poll = null, tick = null, closed = false, amount = (order.amount || 0) / 100;
    function close() { closed = true; clearInterval(poll); clearInterval(tick); bg.remove(); if (o.onClose) o.onClose(); }
    bg.querySelector(".plpay-x").onclick = close;
    bg.addEventListener("click", function (e) { if (e.target === bg) close(); });

    function choose() {
      box.innerHTML = "<div class='plpay-h'><h3>Choose how to pay</h3><p>" + esc(order.description || "") + "</p></div><div class='plpay-b'><div class='plpay-amt'>" + money(amount) + "</div>" +
        "<button class='plpay-opt' data-m='qr'><i class='fa-solid fa-qrcode'></i><span><b>Scan UPI QR</b><small>Google Pay, PhonePe, Paytm, BHIM or any UPI app</small></span></button>" +
        "<button class='plpay-opt' data-m='rzp'><i class='fa-solid fa-credit-card'></i><span><b>Pay online</b><small>UPI apps on this phone, cards, net banking, wallets</small></span></button>" +
        "<p class='plpay-t'><i class='fa-solid fa-shield-halved'></i> Payments are verified automatically by Razorpay.</p></div>";
      box.querySelector("[data-m=qr]").onclick = showQr;
      box.querySelector("[data-m=rzp]").onclick = function () { closed = true; bg.remove(); o.checkout(); };
    }

    function showQr() {
      box.innerHTML = "<div class='plpay-h'><h3>Scan to pay</h3><p>Open any UPI app and scan this code</p></div><div class='plpay-b'><div class='plpay-wait'><span class='plpay-spin'></span> Creating your QR code…</div></div>";
      o.post("payment_qr_create", { transaction_id: order.transaction_id }).then(function (r) {
        if (closed) return;
        if (!r || r.ok === false || r.error) return fail((r && r.error) || "The QR code could not be created.");
        if (r.status === "paid") return paid(r);
        var left = r.expires_in || 900;
        box.querySelector(".plpay-b").innerHTML = "<div class='plpay-amt' style='text-align:center'>" + money(r.amount) + "</div>" +
          "<img class='plpay-qr' src='" + esc(r.qr_image) + "' alt='UPI QR code for " + esc(money(r.amount)) + "'>" +
          "<div class='plpay-apps'><span>Google Pay</span><span>PhonePe</span><span>Paytm</span><span>BHIM</span></div>" +
          "<div class='plpay-wait'><span class='plpay-spin'></span> Waiting for your payment…</div><p class='plpay-t'>Transaction ID " + esc(r.txn_code) + " · QR valid for <b class='plpay-left'></b></p>" +
          "<p class='plpay-t'>Pay the exact amount shown. Do not close this window until the payment is confirmed.</p>" +
          "<button class='plpay-btn ghost' data-m='back'>Choose another way to pay</button>";
        box.querySelector("[data-m=back]").onclick = function () { clearInterval(poll); clearInterval(tick); choose(); };
        var lt = box.querySelector(".plpay-left");
        function show() { lt.textContent = Math.floor(left / 60) + ":" + ("0" + (left % 60)).slice(-2); if (left-- <= 0) expired(); }
        show(); tick = setInterval(show, 1000);
        poll = setInterval(check, 4000);
      });
    }
    function check() {
      o.post("payment_qr_status", { transaction_id: order.transaction_id }).then(function (r) { if (!closed && r && r.status === "paid") paid(r); });
    }
    function expired() {
      clearInterval(tick); clearInterval(poll); check();
      box.querySelector(".plpay-b").innerHTML = "<div class='plpay-err'>This QR code has expired. If you already paid, it will be confirmed automatically.</div>" +
        "<button class='plpay-btn' data-m='new'>Show a new QR code</button><button class='plpay-btn ghost' data-m='back'>Choose another way to pay</button>";
      box.querySelector("[data-m=new]").onclick = showQr;
      box.querySelector("[data-m=back]").onclick = choose;
    }
    function fail(msg) {
      clearInterval(tick); clearInterval(poll);
      box.querySelector(".plpay-b").innerHTML = "<div class='plpay-err'>" + esc(msg) + "</div><button class='plpay-btn' data-m='rzp'>Pay online instead</button><button class='plpay-btn ghost' data-m='back'>Back</button>";
      box.querySelector("[data-m=rzp]").onclick = function () { closed = true; bg.remove(); o.checkout(); };
      box.querySelector("[data-m=back]").onclick = choose;
    }
    function paid(r) {
      clearInterval(tick); clearInterval(poll);
      box.innerHTML = "<div class='plpay-b plpay-ok'><div class='big'><i class='fa-solid fa-check'></i></div><h3 style='margin:0 0 4px'>Payment successful</h3><p class='plpay-t'>Your payment was received and verified.</p>" +
        "<div class='plpay-kv'><div><span>Amount</span><b>" + money(r.amount) + "</b></div><div><span>Transaction ID</span><b>" + esc(r.txn_code) + "</b></div>" +
        (r.payment_id ? "<div><span>UPI reference</span><b>" + esc(r.payment_id) + "</b></div>" : "") + "</div>" +
        "<a class='plpay-btn ghost' href='" + esc(r.receipt_url) + "' target='_blank' rel='noopener'><i class='fa-solid fa-receipt'></i> View receipt</a><button class='plpay-btn' data-m='done'>Continue</button></div>";
      box.querySelector("[data-m=done]").onclick = function () { closed = true; bg.remove(); if (o.onPaid) o.onPaid(r); };
    }
    choose();
  }
  window.PLPay = { open: open };
})();
