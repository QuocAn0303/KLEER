# KLEER - Odoo Server Action: Tu dong duyet Store Credit trong 7 ngay (Phụ lục A, Việc 3)
# Goi tren model: x_yeu_cau_oi_tra_store
# Kieu: Execute Code (Python), chay tren moi ban ghi duoc chon (hoac tu Automation Rule)
#
# Logic:
#   - Tim sale.order theo x_studio_ma_on_hang_goc (client_order_ref / name).
#   - Neu (ngay yeu cau - date_order) <= 7 ngay va co ma van don tra hang:
#       + x_studio_u_ieu_kien_7_ngay = True
#       + Neu x_studio_ma_store_credit trong: sinh ma KLR-SC-<4 ky tu/so>
#       + x_studio_trang_thai_xu_ly = 'Da cap ma'
#       + Ghi note chatter (mail.message)
#   - Neu qua 7 ngay: x_studio_u_ieu_kien_7_ngay = False, khong cap ma, ghi note ly do tu choi.
#
# Mat khau/URL Odoo duoc lay tu moi truong he thong, KHONG hardcode tai day.

from datetime import datetime, timedelta
import secrets

def _generate_store_credit_code():
    return 'KLR-SC-' + secrets.token_hex(2).upper()

for record in records:
    ma_don_hang = (record.x_studio_ma_on_hang_goc or '').strip()
    ma_van_don = (record.x_studio_ma_van_on_tra_hang or '').strip()
    ngay_yeu_cau = (record.create_date or fields.Datetime.now())[:10]
    da_cap_dieu_kien = bool(record.x_studio_u_ieu_kien_7_ngay)
    da_co_ma = (record.x_studio_ma_store_credit or '').strip()

    if da_cap_dieu_kien and da_co_ma != '':
        continue

    # Tim sale.order theo client_order_ref (WC-<order_id>) hoac name
    order = env['sale.order'].search([
        '|', '|',
        ('client_order_ref', '=', ma_don_hang),
        ('client_order_ref', '=', 'WC-' + ma_don_hang),
        ('name', '=', ma_don_hang)
    ], limit=1)

    if not order:
        record.message_post(body='Khong tim thay don hang goc (' + ma_don_hang + ') tren Odoo. Bo qua.')
        continue

    order_date = (order.date_order or fields.Datetime.now())[:10]
    d1 = datetime.strptime(order_date, '%Y-%m-%d')
    d2 = datetime.strptime(ngay_yeu_cau, '%Y-%m-%d')
    diff_days = abs((d2 - d1).days)
    co_van_don = ma_van_don != ''

    if diff_days <= 7 and co_van_don:
        vals = {
            'x_studio_u_ieu_kien_7_ngay': True,
            'x_studio_trang_thai_xu_ly': 'Da cap ma',
        }
        if da_co_ma == '':
            vals['x_studio_ma_store_credit'] = _generate_store_credit_code()

        record.write(vals)

        note = ('KLEER B7 – Da duyet tu dong (7 ngay). Don hang #' + str(order.id) +
                ' (' + ma_don_hang + '), khoang cach ' + str(diff_days) +
                ' ngay, van don: ' + ma_van_don + '.')
        if da_co_ma == '':
            note += ' Ma Store Credit: ' + vals['x_studio_ma_store_credit']
        record.message_post(body=note)
    else:
        vals = {
            'x_studio_u_ieu_kien_7_ngay': False,
            'x_studio_trang_thai_xu_ly': 'Tu choi',
        }
        record.write(vals)

        ly_do = 'Qua han 7 ngay (' + str(diff_days) + ' ngay)' if diff_days > 7 else 'Chua co ma van don tra hang'
        record.message_post(body='KLEER B7 – Tu choi cap ma Store Credit. Ly do: ' + ly_do +
                            '. Don hang #' + str(order.id) + ' (' + ma_don_hang + ').')
