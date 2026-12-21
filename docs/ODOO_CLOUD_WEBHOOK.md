# Kết nối KLEER ↔ Odoo Cloud / Odoo.sh

Tài liệu mô tả **đúng những gì KLEER đang gửi ra ngoài** (đọc từ code `kleer-plugin`),
cách cấu hình phía KLEER, và 3 kiến trúc nối sang Odoo. Chọn kiến trúc tuỳ loại Odoo
bạn dùng:

| Loại Odoo | Nhận webhook trực tiếp? | Kiến trúc |
|---|---|---|
| **Odoo Online (SaaS)** | Không cài được module Python riêng | **A. Middleware** (khuyên dùng) |
| **Odoo.sh** | Có | **B. Custom module controller** |
| Odoo Community tự host | Có | B |

Widget chat **Tư vấn KLEER** là một kênh riêng (7 route), không nằm trong 2 webhook
lead/order. Xem mục 5.

---

## 1. Hợp đồng webhook KLEER đang gửi

### 1.1 Lead — `POST {KLEER_ADUU_API_URL}/api/webhook/crm-lead`

Bắn ra khi khách để lại thông tin ở:
- **Skin Quiz** (`/quiz/`) — `source = "kleer_skin_quiz"`
- **Form liên hệ** (`/contact/`) — `source = "kleer_contact_form"`

Header:
```
Content-Type: application/json; charset=utf-8
X-Tenant-Key: <KLEER_ADUU_TENANT_KEY>
Idempotency-Key: kleer-quiz-<hash>      (chỉ có khi có key; 8–200 ký tự)
```

Body (các field tuỳ chọn bị bỏ nếu rỗng):
```json
{
  "source": "kleer_skin_quiz",
  "fullName": "Nguyễn Văn A",
  "phone": "0901234567",
  "email": "a@example.com",
  "productInterest": "Hồ sơ da: Da dầu | Routine gợi ý: Sữa rửa mặt, Toner",
  "campaignId": "optional"
}
```
- `phone` đã chuẩn hoá về 8–15 chữ số (bỏ khoảng trắng, `+`, `-`, `()`).
- `productInterest` cắt tối đa 500 ký tự; `fullName` bắt buộc; `email` chỉ gửi khi hợp lệ.
- KLEER coi **HTTP 2xx** là thành công và đọc:
```json
{ "success": true, "data": { "leadId": "…", "duplicate": false } }
```
  (`data.duplicate` được ghi log; không có cũng không sao, chỉ cần 2xx.)

### 1.2 Đơn hàng — `POST {KLEER_ADUU_API_URL}/api/webhook/kleer-order`

Bắn ra khi đơn WooCommerce được tạo/đổi trạng thái/hoàn tiền, hoặc bấm nút
**Đồng bộ Aduu** trong trang đơn admin
(`woocommerce_checkout_order_processed`, `woocommerce_store_api_checkout_order_processed`,
`woocommerce_order_status_changed`, `woocommerce_order_refunded`). Các đơn được
gom lại và chỉ gửi 1 lần lúc `shutdown` (tránh gửi trùng trong 1 request).

Header:
```
Content-Type: application/json; charset=utf-8
X-Tenant-Key: <KLEER_ADUU_TENANT_KEY>
X-Kleer-Timestamp: <unix seconds>
X-Kleer-Signature: <hex HMAC-SHA256>
```
**Chữ ký** (bắt buộc kiểm tra ở phía nhận):
```
signature = lower(hex( HMAC_SHA256( key = tenantKey, msg = timestamp + "." + rawBody ) ))
```
`rawBody` là **đúng chuỗi byte** nhận được, chưa parse/format lại JSON.
Từ chối nếu lệch timestamp quá ±300 giây và dùng so sánh hằng thời gian
(`hmac.compare_digest` / `crypto.timingSafeEqual`).

Body:
```json
{
  "eventId": "kleer-order-<orderId>-<hash24>",
  "order": {
    "id": "1234",
    "status": "processing",
    "currency": "VND",
    "total": 450000.0,
    "refunded": 0.0,
    "updatedAt": "2026-12-16T04:30:00.000Z",
    "orderedAt": "2026-12-16T04:29:58.000Z",
    "completedAt": null,
    "customer": {
      "name": "Nguyễn Văn A",
      "phone": "0901234567",
      "email": "a@example.com"
    },
    "items": [
      { "sku": "SRM-001", "name": "Sữa rửa mặt …", "quantity": 2, "total": 300000.0 }
    ]
  }
}
```
Quy tắc:
- `status` chỉ gồm: `pending`, `processing`, `on-hold`, `completed`, `cancelled`,
  `refunded`, `failed` (bỏ tiền tố `wc-`). Đơn nháp/khác trạng thái bị bỏ qua.
- Chỉ đồng bộ đơn **VND**, có **SĐT hợp lệ** (8–15 số) và **≥ 1 item**.
- `sku` lấy SKU WooCommerce; nếu trống thì `WC-<productId>` hoặc `ITEM-<itemId>`.
- `updatedAt`/`completedAt` là UTC ISO-8601 có mili giây.
- `eventId` ổn định theo nội dung đơn → dùng để **chống trùng**.
- KLEER coi **HTTP 2xx** là thành công và đọc:
```json
{ "success": true, "data": { "id": "…", "customerId": "…", "duplicate": false, "stale": false } }
```
  `data.duplicate`, `data.stale`, `data.id`, `data.customerId` đều tuỳ chọn.

### 1.3 Hành vi khi lỗi
- Webhook **fail-open**: lỗi/timeout **không** làm hỏng checkout hay form.
- Timeout: `KLEER_ADUU_TIMEOUT` (mặc định **4s**, kẹp trong 1–15s).
- Log vào error log WordPress kèm orderId/status; có thể xem `docker compose logs php` hoặc `wp-content/debug.log`.
- Chưa cấu hình đủ URL + key → bỏ qua, log `not_configured`.

---

## 2. Cấu hình phía KLEER

Sửa `.env` (file này gitignore):
```dotenv
# Gốc URL dịch vụ nhận webhook (KHÔNG có dấu / cuối)
KLEER_ADUU_API_URL=https://odoo-bridge.tencongty.com
# Chuỗi bí mật dùng làm tenant key + khoá HMAC
KLEER_ADUU_TENANT_KEY=doi-thanh-chuoi-ngau-nhien-32-byte
KLEER_ADUU_TIMEOUT=8
```
Tạo key mạnh:
```powershell
[Convert]::ToHexString([Security.Cryptography.RandomNumberGenerator]::GetBytes(32)).ToLower()
```
Áp dụng:
```powershell
docker compose up -d php
docker exec kleer-php printenv KLEER_ADUU_API_URL KLEER_ADUU_TENANT_KEY
```
Lưu ý: `wp-config.php` cũng có thể `define('KLEER_ADUU_API_URL', …)` / `define('KLEER_ADUU_TENANT_KEY', …)` — **constant thắng env**.

Test nhanh từ container PHP — dùng here-string để tránh lỗi quote của PowerShell:

```powershell
@'
<?php
require '/var/www/html/wp-load.php';
$url = 'https://odoo-bridge.tencongty.com';   // đổi URL
$key = getenv('KLEER_ADUU_TENANT_KEY');        // đọc key từ env của container

$raw = wp_json_encode(['source' => 'kleer_contact_form', 'fullName' => 'Test', 'phone' => '0901234567']);
$r = wp_remote_post($url . '/api/webhook/crm-lead', [
  'timeout' => 10,
  'headers' => [
    'Content-Type'    => 'application/json; charset=utf-8',
    'X-Tenant-Key'    => $key,
    'Idempotency-Key' => 'test-' . time(),
  ],
  'body' => $raw,
]);
echo is_wp_error($r) ? $r->get_error_message() : (wp_remote_retrieve_response_code($r) . ' ' . wp_remote_retrieve_body($r));
echo "\n";
'@ | docker exec -i kleer-php php
```

Kiểm tra chữ ký đơn hàng (phía nhận phải tính giống hệt):

```powershell
@'
<?php
$key = 'secret'; $ts = (string) time();
$raw = '{"eventId":"kleer-order-1-abc","order":{"id":"1"}}';
echo hash_hmac('sha256', $ts . '.' . $raw, $key) . "\n";   // giá trị cho header X-Kleer-Signature
'@ | docker exec -i kleer-php php
```

---

## 3. Kiến trúc A — Odoo Online (SaaS) + middleware  *(khuyên dùng)*

Odoo Online **không cho cài module Python riêng** nên không tự dựng endpoint nhận
webhook được. Cách chuẩn: dựng một middleware nhỏ (Node/Express, n8n, Make, Cloudflare
Worker…) nhận webhook từ KLEER rồi gọi **API ngoài của Odoo** (XML-RPC / JSON-RPC).

```
KLEER (WordPress) ──HTTPS webhook──► Middleware ──XML-RPC/JSON-RPC──► Odoo Online
      (X-Tenant-Key, HMAC)              (xác thực, map dữ liệu)        crm.lead / sale.order
```

### 3.1 Chuẩn bị Odoo Online
1. Cài app **CRM** và **Sales** (hoặc **Inventory** nếu cần).
2. Bật **External API** và tạo **API key**: *Avatar → My Profile → Account Security →
   New API Key*. Ghi lại: `db` (subdomain, vd `congty-kleer`), `login` (email admin), `api_key`.
3. (Nếu muốn lưu ID KLEER) Studio tạo field trên `crm.lead` và `sale.order`, ví dụ
   `x_kleer_lead_id` (Char), `x_kleer_order_id` (Char) — để chống trùng & cập nhật sau này.
4. Đảm bảo sản phẩm có `default_code` (Mã nội bộ) **trùng SKU KLEER** để map dòng đơn.

### 3.2 Gọi Odoo từ middleware
Odoo Online dùng JSON-RPC tại `https://<db>.odoo.com/jsonrpc` (XML-RPC cũng được:
`/xmlrpc/2/common`, `/xmlrpc/2/object`). Auth bằng API key.

Ví dụ Node.js (Express) tối giản — **verify HMAC** rồi tạo lead:
```js
import express from 'express';
import crypto from 'node:crypto';

const { ODOO_URL, ODOO_DB, ODOO_LOGIN, ODOO_API_KEY, TENANT_KEY } = process.env;
const app = express();
app.use(express.json({ verify: (req, _res, buf) => { req.rawBody = buf.toString('utf8'); } }));

function verifyOrder(req) {
  const ts = Number(req.header('X-Kleer-Timestamp') || 0);
  const sig = String(req.header('X-Kleer-Signature') || '');
  if (!ts || Math.abs(Date.now() / 1000 - ts) > 300) return false;
  const expected = crypto.createHmac('sha256', TENANT_KEY)
    .update(`${ts}.${req.rawBody}`).digest('hex');
  return sig.length === expected.length &&
         crypto.timingSafeEqual(Buffer.from(sig), Buffer.from(expected));
}

async function rpc(service, method, args) {
  const res = await fetch(`${ODOO_URL}/jsonrpc`, {
    method: 'POST', headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ jsonrpc: '2.0', method: 'call', id: Date.now(), params: { service, method, args } }),
  });
  const j = await res.json();
  if (j.error) throw new Error(JSON.stringify(j.error));
  return j.result;
}
async function callKw(model, method, args, kwargs = {}) {
  return rpc('object', 'execute_kw', [ODOO_DB, uid, ODOO_API_KEY, model, method, args, kwargs]);
}
const uid = (await rpc('common', 'authenticate', [ODOO_DB, ODOO_LOGIN, ODOO_API_KEY, {}]));

app.post('/api/webhook/crm-lead', async (req, res) => {
  if (req.header('X-Tenant-Key') !== TENANT_KEY) return res.status(401).end();
  const b = req.body;
  // chống trùng bằng Idempotency-Key nếu cần (bảng riêng hoặc field Studio)
  const leadId = await callKw('crm.lead', 'create', [{
    name: `KLEER – ${b.fullName}`,
    contact_name: b.fullName,
    phone: b.phone,
    email_from: b.email || false,
    description: `${b.source}\n${b.productInterest || ''}`,
    type: 'lead',
    x_kleer_lead_id: req.header('Idempotency-Key') || false,
  }]);
  res.json({ success: true, data: { leadId: String(leadId), duplicate: false } });
});

app.post('/api/webhook/kleer-order', async (req, res) => {
  if (req.header('X-Tenant-Key') !== TENANT_KEY) return res.status(401).end();
  if (!verifyOrder(req)) return res.status(401).json({ message: 'bad signature' });
  const o = req.body.order;

  // Tìm/tạo khách theo SĐT (hoặc email)
  const found = await callKw('res.partner', 'search', [[['phone', '=', o.customer.phone]]], { limit: 1 });
  let partnerId = found[0];
  if (!partnerId) {
    partnerId = await callKw('res.partner', 'create', [{ name: o.customer.name, phone: o.customer.phone, email: o.customer.email || false }]);
  }
  // Map SKU → product.product
  const lines = [];
  for (const it of o.items) {
    const p = await callKw('product.product', 'search', [[['default_code', '=', it.sku]]], { limit: 1 });
    lines.push([0, 0, { product_id: p[0] || false, name: it.name, product_uom_qty: it.quantity, price_unit: it.quantity ? it.total / it.quantity : it.total }]);
  }
  // Chống trùng: tìm theo x_kleer_order_id
  const existing = await callKw('sale.order', 'search', [[['x_kleer_order_id', '=', o.id]]], { limit: 1 });
  let orderId = existing[0];
  if (!orderId) {
    orderId = await callKw('sale.order', 'create', [{
      partner_id: partnerId, order_line: lines, client_order_ref: `KLEER-${o.id}`, x_kleer_order_id: o.id,
    }]);
  }
  res.json({ success: true, data: { id: String(orderId), customerId: String(partnerId), duplicate: Boolean(existing[0]) } });
});

app.listen(process.env.PORT || 8088);
```

Map trạng thái KLEER → Odoo (tuỳ quy trình, gợi ý):
| KLEER | Odoo `sale.order.state` |
|---|---|
| `pending`, `on-hold` | `draft` (báo giá/đơn nháp) |
| `processing` | `sale` (đã xác nhận) |
| `completed` | `sale` + `invoice_status`/giao hàng hoàn tất |
| `cancelled`, `failed` | `cancel` |
| `refunded` | tạo credit note / điều chỉnh, không đổi state tuỳ chính sách |

`updatedAt` dùng để bỏ qua bản ghi cũ hơn (stale) — lưu lại timestamp đã xử lý.

> Odoo Online có thể lưu middleware trên bất kỳ host nào (Vercel, Render, VPS, Cloudflare
> Worker + KV cho idempotency). Nếu dùng n8n: node **Webhook** + node **Odoo** có sẵn,
> nhưng phải tự verify HMAC ở node Code.

---

## 4. Kiến trúc B — Odoo.sh / Odoo tự host: module nhận trực tiếp

Trên Odoo.sh (hoặc Community/Enterprise tự host) bạn thêm 1 module Python, đẩy lên git,
Odoo.sh build & chạy. Controller dùng `http.route(type='json')`.

```python
# models/controllers.py  (module: kleer_webhook)
import hmac, hashlib, json, time
from odoo import http
from odoo.http import request

TENANT_KEY = "doi-thanh-chuoi-bi-mat"  # nên đọc từ ir.config_parameter

def _valid_order(req):
    ts = int(req.httprequest.headers.get("X-Kleer-Timestamp", "0"))
    sig = req.httprequest.headers.get("X-Kleer-Signature", "")
    raw = req.httprequest.get_data(as_text=True)
    if abs(time.time() - ts) > 300:
        return False
    expected = hmac.new(TENANT_KEY.encode(), f"{ts}.{raw}".encode(), hashlib.sha256).hexdigest()
    return hmac.compare_digest(sig, expected)

class KleerWebhook(http.Controller):
    @http.route("/api/webhook/crm-lead", type="json", auth="public", csrf=False, methods=["POST"])
    def lead(self, **kwargs):
        # type="json" đã parse body; cần header thì đọc request.httprequest.headers
        if request.httprequest.headers.get("X-Tenant-Key") != TENANT_KEY:
            request.make_json_response({"message": "forbidden"}, status=401)
        b = kwargs
        lead = request.env["crm.lead"].sudo().create({
            "name": f"KLEER – {b.get('fullName','')}",
            "contact_name": b.get("fullName"),
            "phone": b.get("phone"),
            "email_from": b.get("email"),
            "description": f"{b.get('source','')}\n{b.get('productInterest','')}",
        })
        return {"success": True, "data": {"leadId": str(lead.id), "duplicate": False}}

    # Lưu ý: type="json" không cho lấy raw body dễ dàng để verify HMAC.
    # Với /kleer-order nên dùng type="http" và tự json.loads(request.httprequest.get_data()).
    @http.route("/api/webhook/kleer-order", type="http", auth="public", csrf=False, methods=["POST"])
    def order(self):
        if request.httprequest.headers.get("X-Tenant-Key") != TENANT_KEY or not _valid_order(request):
            return request.make_json_response({"message": "unauthorized"}, status=401)
        o = json.loads(request.httprequest.get_data(as_text=True))["order"]
        # ... map partner, product theo default_code, sale.order ...
        return request.make_json_response({"success": True, "data": {"id": "…", "customerId": "…", "duplicate": False}})
```

Đăng ký route trong `__manifest__.py` (module phải `depends: ['crm', 'sale']`), rồi
trỏ KLEER `KLEER_ADUU_API_URL` về `https://<db>.odoo.sh` (hoặc domain tự host) — hết,
không cần middleware.

---

## 5. Widget chat Tư vấn KLEER (7 route riêng)

Widget **không** dùng 2 webhook trên. Nó gọi `admin-ajax.php` → `kleer-chat.php` →
chuyển tiếp sang một "CRM backend" theo giao thức riêng:

```
Base URL đọc từ WP option  kleer_aduu_crm_url   (ưu tiên)
                  hoặc     kleer_chat_crm_url
Key  đọc từ WP option      kleer_aduu_crm_key
                  hoặc     kleer_chat_crm_key
Header mọi request:  X-Tenant-Key: <key>
POST {base}/api/kleer-chat/<operation>   body JSON
```

7 operation:
| operation | body | kỳ vọng `data` trả về |
|---|---|---|
| `start` | `{name,email,verified,consent}` | `{token}` |
| `messages` | `{token}` | `[{id,authorName,direction,content,createdAt}]` |
| `send` | `{token,content,clientId}` | (tuỳ ý) |
| `mode` | `{token,mode:"AI"\|"HUMAN"}` | (tuỳ ý) |
| `orders` | `{token,accountEmail}` | `[{id,orderCode,status,paymentMethod,paymentStatus,total,shippingName,shippingPhone,shippingAddress,items,cancellation}]` |
| `shipping` | `{token,orderId,name,phone,address}` | (tuỳ ý) |
| `cancel` | `{token,orderId,reason,bankName,accountNumber,accountName}` | (tuỳ ý) |

Mọi response: `{"success": true, "data": …}` khi OK; lỗi thì HTTP 4xx/5xx kèm
`{"success": false, "message"?: "…"}` (widget hiển thị `message`).
Lưu ý: `start`/`messages`/`send`… thực chất là chat real-time dạng polling, cần bạn
dựng state (hội thoại, tin nhắn, phân ca) — **không có sẵn trong Odoo**. Muốn thay bằng
Odoo thì cần middleware giữ state (DB/Redis) và tuỳ chọn đẩy lead sang `crm.lead`,
đơn sang `sale.order`.

Cấu hình nhanh trong WordPress:
```powershell
docker exec kleer-mariadb mariadb -ukleer_user -pkleer_password_here_change_me kleer_db -e "
  UPDATE wp_options SET option_value='https://chat-bridge.tencongty.com' WHERE option_name='kleer_aduu_crm_url';
  UPDATE wp_options SET option_value='<tenant-key>'                     WHERE option_name='kleer_aduu_crm_key';"
docker exec kleer-redis redis-cli FLUSHALL
```
Nếu chưa cấu hình URL (rỗng), widget vẫn hiện nhưng bấm gửi sẽ báo
`"Kênh tư vấn chưa sẵn sàng. Vui lòng thử lại sau."` (HTTP 503).

---

## 6. Checklist kiểm thử

1. **Kết nối**: từ `kleer-php` gọi thử URL webhook, phải ra 2xx.
2. **Chữ ký**: gửi `kleer-order` sai/thiếu `X-Kleer-Signature` → phải 401; đúng → 200.
3. **Lead**: submit form `/contact/` hoặc `/quiz/` → thấy bản ghi trong Odoo, log PHP không lỗi.
4. **Đơn**: tạo đơn COD VND có SĐT → xem `sale.order`/`crm.lead` trong Odoo; đổi trạng thái
   đơn (processing → completed) → cập nhật đúng, không tạo trùng.
5. **Chống trùng**: gửi lại cùng `eventId`/`Idempotency-Key` → không tạo bản ghi thứ 2.
6. **Timeout**: set `KLEER_ADUU_TIMEOUT=2`, tắt middleware → checkout vẫn thành công, chỉ log lỗi.
7. **Chat**: đặt `kleer_aduu_crm_url` → mở widget, bấm *Bắt đầu tư vấn* → nhận `token`.

> Ghi chú: repo này hiện **chưa có** middleware/controller Odoo nào — phần code trên là
> mẫu để bạn triển khai. Nếu muốn, có thể bổ sung thư mục `integrations/odoo-bridge/`
> (Node) hoặc module `kleer_webhook` vào repo để dùng luôn.
