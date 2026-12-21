import 'dart:async';

import 'package:flutter/material.dart';
import 'package:razorpay_flutter/razorpay_flutter.dart';

import '../l10n/app_localizations.dart';
import 'api.dart';
import 'app_state.dart';
import 'models.dart';
import 'screens/receipt_screen.dart';
import 'widgets.dart';

/// Places a donation or pooja booking, takes the payment and opens the receipt.
///
/// The website creates the order (and the Razorpay order), Razorpay's own
/// checkout takes the payment (UPI apps, cards, netbanking), and the website
/// checks Razorpay's signature before marking the order paid.
Future<void> checkout(BuildContext context, Map<String, dynamic> body) async {
  final state = AppScope.read(context);
  final t = L.of(context);
  final api = state.api;
  final navigator = Navigator.of(context);

  showDialog<void>(
    context: context,
    barrierDismissible: false,
    builder: (_) => PopScope(
      canPop: false,
      child: AlertDialog(
        content: Row(children: [const CircularProgressIndicator(), const SizedBox(width: 20), Expanded(child: Text(t.pleaseWait))]),
      ),
    ),
  );
  void closeSpinner() => navigator.pop();

  try {
    final order = await api.placeOrder(body);
    late final Receipt receipt;

    if (order.payment == 'razorpay' && order.razorpay != null) {
      closeSpinner();
      final result = await _razorpay(order.razorpay!);
      if (!context.mounted) return;
      if (result.success == null) {
        showMessage(context, result.error == null ? t.paymentCancelled : t.paymentFailed(result.error!));
        return;
      }
      _spinnerAgain(context, t);
      receipt = await api.confirm({
        'order_id': order.orderId,
        'order_key': order.orderKey,
        'razorpay_payment_id': result.success!.paymentId,
        'razorpay_order_id': result.success!.orderId,
        'razorpay_signature': result.success!.signature,
      });
      closeSpinner();
    } else {
      closeSpinner();
      if (!context.mounted) return;
      final ok = await showDialog<bool>(
        context: context,
        builder: (dialogContext) => AlertDialog(
          title: Text(t.testPaymentTitle),
          content: Text(t.testPaymentBody),
          actions: [
            TextButton(onPressed: () => Navigator.of(dialogContext).pop(false), child: Text(t.cancel)),
            FilledButton(onPressed: () => Navigator.of(dialogContext).pop(true), child: Text(t.payTest)),
          ],
        ),
      );
      if (ok != true || !context.mounted) return;
      _spinnerAgain(context, t);
      receipt = await api.confirm({'order_id': order.orderId, 'order_key': order.orderKey});
      closeSpinner();
    }

    await state.addReceipt(receipt);
    await navigator.pushReplacement(MaterialPageRoute<void>(builder: (_) => ReceiptScreen(saved: SavedReceipt.fromReceipt(receipt), initial: receipt)));
  } on Exception catch (e) {
    // Every failure happens while the "please wait" dialog is open.
    if (navigator.canPop()) closeSpinner();
    if (context.mounted) showMessage(context, errorMessage(context, e));
  }
}

void _spinnerAgain(BuildContext context, L t) {
  showDialog<void>(
    context: context,
    barrierDismissible: false,
    builder: (_) => PopScope(
      canPop: false,
      child: AlertDialog(
        content: Row(children: [const CircularProgressIndicator(), const SizedBox(width: 20), Expanded(child: Text(t.pleaseWait))]),
      ),
    ),
  );
}

class _RazorpayResult {
  const _RazorpayResult({this.success, this.error});
  final PaymentSuccessResponse? success;
  final String? error; // null with no success = the devotee closed the checkout
}

Future<_RazorpayResult> _razorpay(Map<String, dynamic> r) {
  final done = Completer<_RazorpayResult>();
  final razorpay = Razorpay();
  void finish(_RazorpayResult result) {
    if (!done.isCompleted) done.complete(result);
    razorpay.clear();
  }

  razorpay.on(Razorpay.EVENT_PAYMENT_SUCCESS, (PaymentSuccessResponse res) => finish(_RazorpayResult(success: res)));
  razorpay.on(Razorpay.EVENT_PAYMENT_ERROR, (PaymentFailureResponse res) {
    // Code 2 (PAYMENT_CANCELLED) is the devotee closing the checkout.
    final cancelled = res.code == Razorpay.PAYMENT_CANCELLED;
    finish(_RazorpayResult(error: cancelled ? null : (res.message ?? '${res.code}')));
  });
  razorpay.on(Razorpay.EVENT_EXTERNAL_WALLET, (ExternalWalletResponse res) => finish(const _RazorpayResult()));

  final prefill = r['prefill'] is Map ? Map<String, dynamic>.from(r['prefill'] as Map) : <String, dynamic>{};
  razorpay.open({
    'key': r['key_id'],
    'order_id': r['order_id'],
    'amount': r['amount'],
    'currency': r['currency'] ?? 'INR',
    'name': r['name'],
    'description': r['description'],
    'prefill': prefill,
    'theme': {'color': '#C4501A'},
  });
  return done.future;
}
