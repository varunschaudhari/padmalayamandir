import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';
import 'package:webview_flutter/webview_flutter.dart';

import '../../l10n/app_localizations.dart';
import '../api.dart';
import '../widgets.dart';

/// A page of the temple website (history, visit, gallery, news) shown inside
/// the app without the site's own header and footer (?pdm_app=1). Links to
/// other sites open in the browser.
class WebPageScreen extends StatefulWidget {
  const WebPageScreen({super.key, required this.title, required this.url});

  final String title;
  final String url;

  @override
  State<WebPageScreen> createState() => _WebPageScreenState();
}

class _WebPageScreenState extends State<WebPageScreen> {
  late final WebViewController _controller;
  int _progress = 0;
  bool _failed = false;

  static final String _siteHost = Uri.parse(siteUrl).host;

  /// Same-site pages keep the in-app layout.
  static Uri _inApp(Uri uri) {
    if (uri.host != _siteHost || uri.queryParameters.containsKey('pdm_app')) return uri;
    return uri.replace(queryParameters: {...uri.queryParameters, 'pdm_app': '1'});
  }

  @override
  void initState() {
    super.initState();
    _controller = WebViewController()
      ..setJavaScriptMode(JavaScriptMode.unrestricted)
      ..setNavigationDelegate(
        NavigationDelegate(
          onProgress: (p) => setState(() => _progress = p),
          onWebResourceError: (error) {
            if (error.isForMainFrame ?? true) setState(() => _failed = true);
          },
          onNavigationRequest: (request) {
            final uri = Uri.tryParse(request.url);
            if (uri == null) return NavigationDecision.prevent;
            if (uri.host != _siteHost) {
              launchUrl(uri, mode: LaunchMode.externalApplication);
              return NavigationDecision.prevent;
            }
            final inApp = _inApp(uri);
            if (inApp != uri) {
              _controller.loadRequest(inApp);
              return NavigationDecision.prevent;
            }
            return NavigationDecision.navigate;
          },
        ),
      );
    _load();
  }

  void _load() {
    setState(() => _failed = false);
    final uri = Uri.tryParse(widget.url);
    if (uri != null && widget.url.isNotEmpty) _controller.loadRequest(_inApp(uri));
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Text(widget.title),
        bottom: _progress < 100 && !_failed
            ? PreferredSize(preferredSize: const Size.fromHeight(3), child: LinearProgressIndicator(value: _progress / 100, minHeight: 3))
            : null,
      ),
      body: _failed ? ErrorPanel(message: L.of(context).errorNetwork, onRetry: _load) : WebViewWidget(controller: _controller),
    );
  }
}
