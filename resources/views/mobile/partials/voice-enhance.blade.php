{{-- Clears up chat voice notes while they are recorded. Phone mics give a bass-heavy, dull
     voice; this trims the low rumble, lifts the clarity range and evens out the loudness
     (the "after2" setting the owner picked by ear). Any failure falls back to the raw mic. --}}
<script nonce="{{ $cspNonce ?? '' }}">
(function () {
    if (window.DlinicVoice) return;

    function enhance(raw) {
        try {
            const AudioCtx = window.AudioContext || window.webkitAudioContext;
            if (!AudioCtx || !raw || !raw.getAudioTracks().length) return raw;

            const ctx = new AudioCtx();
            const source = ctx.createMediaStreamSource(raw);

            const filter = (type, frequency, gain = 0, q = 1) => {
                const node = ctx.createBiquadFilter();
                node.type = type;
                node.frequency.value = frequency;
                node.gain.value = gain;
                node.Q.value = q;
                return node;
            };

            const rumbleCut = filter('highpass', 150, 0, 0.7);
            const muddyCut = filter('peaking', 250, -5, 1);
            const presence = filter('peaking', 2500, 4, 1.2);
            const air = filter('highshelf', 3500, 10);

            const compressor = ctx.createDynamicsCompressor();
            compressor.threshold.value = -24;
            compressor.ratio.value = 3;
            compressor.knee.value = 6;
            compressor.attack.value = 0.005;
            compressor.release.value = 0.08;

            const makeup = ctx.createGain();
            makeup.gain.value = 1.6;

            const limiter = ctx.createDynamicsCompressor();
            limiter.threshold.value = -1;
            limiter.knee.value = 0;
            limiter.ratio.value = 20;
            limiter.attack.value = 0.001;
            limiter.release.value = 0.05;

            const output = ctx.createMediaStreamDestination();
            source.connect(rumbleCut).connect(muddyCut).connect(presence).connect(air)
                .connect(compressor).connect(makeup).connect(limiter).connect(output);

            if (ctx.state === 'suspended') ctx.resume().catch(() => {});

            // Stopping the recorded track also releases the microphone and the audio engine.
            output.stream.getAudioTracks().forEach(track => {
                track.stop = function () {
                    MediaStreamTrack.prototype.stop.call(track);
                    raw.getTracks().forEach(t => t.stop());
                    ctx.close().catch(() => {});
                };
            });

            return output.stream;
        } catch (e) {
            return raw;
        }
    }

    window.DlinicVoice = { enhance };
})();
</script>
