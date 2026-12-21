import 'package:audioplayers/audioplayers.dart';
import 'package:flutter/foundation.dart';

import 'api.dart';

/// The mantra, played softly on a loop. Starts when the app opens (unless
/// the devotee turned that off) and pauses while the app is in the background.
class Mantra extends ChangeNotifier {
  Mantra._();

  static final Mantra instance = Mantra._();

  final AudioPlayer _player = AudioPlayer();
  bool _ready = false;
  bool _playing = false;
  bool _resumeOnReturn = false;

  bool get playing => _playing;

  Future<void> _setup() async {
    if (_ready) return;
    _ready = true;
    await _player.setReleaseMode(ReleaseMode.loop);
    await _player.setVolume(0.5);
    _player.onPlayerStateChanged.listen((state) {
      final now = state == PlayerState.playing;
      if (now != _playing) {
        _playing = now;
        notifyListeners();
      }
    });
  }

  Future<void> play() async {
    try {
      await _setup();
      if (_player.state == PlayerState.paused) {
        await _player.resume();
      } else {
        await _player.play(UrlSource(mantraUrl));
      }
    } on Exception catch (e) {
      debugPrint('Mantra could not play: $e');
    }
  }

  Future<void> stop() async {
    if (!_ready) return;
    await _player.pause();
  }

  Future<void> toggle() => _playing ? stop() : play();

  /// App went to the background: pause, and remember to carry on later.
  Future<void> pauseForBackground() async {
    _resumeOnReturn = _playing;
    if (_playing) await stop();
  }

  Future<void> resumeFromBackground() async {
    if (_resumeOnReturn) await play();
    _resumeOnReturn = false;
  }
}
