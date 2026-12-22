import 'api.dart';
import 'models.dart';

/// Shares the temple data between screens so switching tabs does not refetch.
/// Each request is kept per language; a failed one is forgotten so the next
/// visit tries again.
class DataCache {
  DataCache._();

  static final DataCache instance = DataCache._();

  final Map<String, Future<dynamic>> _cache = {};

  Future<T> _memo<T>(String key, Future<T> Function() load, bool refresh) {
    if (!refresh && _cache.containsKey(key)) return _cache[key]! as Future<T>;
    final future = load();
    _cache[key] = future;
    future.then((_) {}, onError: (Object _) {
      if (identical(_cache[key], future)) _cache.remove(key);
    });
    return future;
  }

  Future<AppData> app(Api api, {bool refresh = false}) => _memo('app:${api.lang}', api.app, refresh);

  Future<List<Festival>> festivals(Api api, {bool refresh = false}) =>
      _memo('festivals:${api.lang}', () => api.festivals(limit: 60), refresh);

  Future<List<Pooja>> poojas(Api api, {bool refresh = false}) => _memo('poojas:${api.lang}', api.poojas, refresh);

  Future<PrasadCatalog> prasad(Api api, {bool refresh = false}) => _memo('prasad:${api.lang}', api.prasad, refresh);

  Future<VolunteerOptions> volunteerOptions(Api api, {bool refresh = false}) =>
      _memo('volunteer:${api.lang}', api.volunteerOptions, refresh);

  void clear() => _cache.clear();
}
