{{-- ============================================================
     OJT SYNC - STUDENT ATTENDANCE LOCATION MAP
     ============================================================ --}}

<p class="ojt-location-privacy-note">
    After verifying your GPS location, OJT Sync will use
    the detected coordinates to display a map and an
    estimated address through OpenStreetMap.
</p>

<section
    class="ojt-location-panel"
    data-reverse-url="{{ route('student.attendance.location.reverse') }}"
    hidden
>

    <div class="ojt-location-heading">

        <div>

            <span class="ojt-location-kicker">
                GPS LOCATION
            </span>

            <h3 class="ojt-location-title">
                Your Current Location
            </h3>

            <p class="ojt-location-description">
                Map position based on your verified GPS coordinates.
            </p>

        </div>

        <span class="ojt-location-badge">
            GPS Detected
        </span>

    </div>


    {{-- ========================================================
         LOCATION DETAILS
         ======================================================== --}}

    <div class="ojt-location-details">

        <div class="ojt-location-detail">

            <span class="ojt-location-label">
                City / Municipality
            </span>

            <strong
                class="ojt-location-value"
                data-location-city
            >
                Looking up...
            </strong>

        </div>


        <div class="ojt-location-detail">

            <span class="ojt-location-label">
                Barangay / Neighborhood
            </span>

            <strong
                class="ojt-location-value"
                data-location-barangay
            >
                Looking up...
            </strong>

        </div>


        <div class="ojt-location-detail">

            <span class="ojt-location-label">
                Province
            </span>

            <strong
                class="ojt-location-value"
                data-location-province
            >
                Looking up...
            </strong>

        </div>


        <div class="ojt-location-detail">

            <span class="ojt-location-label">
                GPS Accuracy
            </span>

            <strong
                class="ojt-location-value"
                data-location-accuracy
            >
                —
            </strong>

        </div>

    </div>


    {{-- ========================================================
         FULL ADDRESS
         ======================================================== --}}

    <div class="ojt-location-address">

        <span class="ojt-location-label">
            Detected Address
        </span>

        <p
            class="ojt-location-address-value"
            data-location-address
        >
            Looking up your address...
        </p>

    </div>


    {{-- ========================================================
         INTERACTIVE MAP
         ======================================================== --}}

    <div class="ojt-location-map-wrapper">

        <div
            class="ojt-location-map"
            role="region"
            aria-label="Map showing your detected attendance location"
        ></div>

    </div>


    {{-- ========================================================
         MAP STATUS
         ======================================================== --}}

    <p
        class="ojt-location-status"
        role="status"
        aria-live="polite"
        data-location-status
    >
        Preparing your map...
    </p>


    <p class="ojt-location-disclaimer">
        The marker shows your detected coordinates.
        The surrounding circle represents GPS accuracy.
        Street and barangay names are estimates from map data.
    </p>

</section>


@once

    {{-- ========================================================
         LOCATION MAP STYLES
         ======================================================== --}}

    @push('styles')

        <link
            rel="stylesheet"
            href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
            integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY="
            crossorigin=""
        >

        <style>

            .ojt-location-privacy-note {
                margin: 14px 0 0;
                color: #64748b;
                font-size: 12px;
                line-height: 1.7;
            }

            .ojt-location-panel[hidden] {
                display: none !important;
            }

            .ojt-location-panel {
                margin-top: 20px;
                padding: 20px;
                border: 1px solid #d8e5f3;
                border-radius: 16px;
                background: #f8fbff;
            }

            .ojt-location-heading {
                display: flex;
                align-items: flex-start;
                justify-content: space-between;
                gap: 12px;
                margin-bottom: 18px;
            }

            .ojt-location-kicker {
                display: block;
                margin-bottom: 5px;
                color: #2563eb;
                font-size: 10px;
                font-weight: 800;
                letter-spacing: 1.2px;
            }

            .ojt-location-title {
                margin: 0;
                color: #102a4a;
                font-size: 18px;
                font-weight: 800;
                line-height: 1.4;
            }

            .ojt-location-description {
                margin: 6px 0 0;
                color: #64748b;
                font-size: 12px;
                line-height: 1.6;
            }

            .ojt-location-badge {
                flex-shrink: 0;
                padding: 7px 11px;
                border: 1px solid #bbf7d0;
                border-radius: 999px;
                background: #f0fdf4;
                color: #166534;
                font-size: 11px;
                font-weight: 800;
            }

            .ojt-location-details {
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 12px;
                margin-bottom: 14px;
            }

            .ojt-location-detail {
                min-width: 0;
                padding: 14px;
                border: 1px solid #e2e8f0;
                border-radius: 12px;
                background: #ffffff;
            }

            .ojt-location-label {
                display: block;
                margin-bottom: 7px;
                color: #64748b;
                font-size: 11px;
                font-weight: 700;
            }

            .ojt-location-value {
                display: block;
                overflow-wrap: anywhere;
                color: #102a4a;
                font-size: 13px;
                font-weight: 800;
                line-height: 1.5;
            }

            .ojt-location-address {
                padding: 15px;
                margin-bottom: 14px;
                border: 1px solid #e2e8f0;
                border-radius: 12px;
                background: #ffffff;
            }

            .ojt-location-address-value {
                margin: 0;
                color: #102a4a;
                font-size: 13px;
                font-weight: 700;
                line-height: 1.7;
                overflow-wrap: anywhere;
            }

            .ojt-location-map-wrapper {
                overflow: hidden;
                border: 1px solid #d5e2ef;
                border-radius: 14px;
                background: #e2e8f0;
            }

            .ojt-location-map {
                width: 100%;
                height: 300px;
                z-index: 0;
            }

            .ojt-location-status {
                margin: 12px 0 0;
                color: #475569;
                font-size: 12px;
                line-height: 1.6;
            }

            .ojt-location-status.is-error {
                color: #b91c1c;
            }

            .ojt-location-disclaimer {
                margin: 8px 0 0;
                color: #94a3b8;
                font-size: 11px;
                line-height: 1.6;
            }

            @media (max-width: 600px) {

                .ojt-location-panel {
                    padding: 14px;
                }

                .ojt-location-heading {
                    flex-direction: column;
                }

                .ojt-location-details {
                    grid-template-columns: 1fr;
                }

                .ojt-location-map {
                    height: 240px;
                }

            }

        </style>

    @endpush


    {{-- ========================================================
         LOCATION MAP JAVASCRIPT
         ======================================================== --}}

    @push('scripts')

        <script
            src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
            integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo="
            crossorigin=""
        ></script>

        <script>

            document.addEventListener(
                'DOMContentLoaded',
                function () {

                    const forms = document.querySelectorAll(
                        '.attendance-verification-form'
                    );

                    forms.forEach(function (form) {

                        const panel = form.querySelector(
                            '.ojt-location-panel'
                        );

                        if (!panel) {
                            return;
                        }

                        const latitudeInput = form.querySelector(
                            '.gps-latitude'
                        );

                        const longitudeInput = form.querySelector(
                            '.gps-longitude'
                        );

                        const accuracyInput = form.querySelector(
                            '.gps-accuracy'
                        );

                        const gpsResult = form.querySelector(
                            '.gps-result'
                        );

                        const gpsButton = form.querySelector(
                            '.gps-button'
                        );

                        const mapElement = panel.querySelector(
                            '.ojt-location-map'
                        );

                        const cityElement = panel.querySelector(
                            '[data-location-city]'
                        );

                        const barangayElement = panel.querySelector(
                            '[data-location-barangay]'
                        );

                        const provinceElement = panel.querySelector(
                            '[data-location-province]'
                        );

                        const accuracyElement = panel.querySelector(
                            '[data-location-accuracy]'
                        );

                        const addressElement = panel.querySelector(
                            '[data-location-address]'
                        );

                        const statusElement = panel.querySelector(
                            '[data-location-status]'
                        );

                        const reverseUrl = panel.dataset.reverseUrl;

                        const csrfToken = form.querySelector(
                            'input[name="_token"]'
                        )?.value;

                        let map = null;

                        let marker = null;

                        let accuracyCircle = null;

                        let previousLocationKey = '';

                        let activeRequest = null;

                        let refreshTimer = null;


                        /*
                        |--------------------------------------------------------------------------
                        | Display Status
                        |--------------------------------------------------------------------------
                        */

                        function setStatus(message, isError = false) {

                            if (!statusElement) {
                                return;
                            }

                            statusElement.textContent = message;

                            statusElement.classList.toggle(
                                'is-error',
                                isError
                            );
                        }


                        /*
                        |--------------------------------------------------------------------------
                        | Reset Address Labels
                        |--------------------------------------------------------------------------
                        */

                        function resetAddress() {

                            cityElement.textContent = 'Looking up...';

                            barangayElement.textContent = 'Looking up...';

                            provinceElement.textContent = 'Looking up...';

                            addressElement.textContent =
                                'Looking up your approximate address...';
                        }


                        /*
                        |--------------------------------------------------------------------------
                        | Hide Map When GPS Is Not Verified
                        |--------------------------------------------------------------------------
                        */

                        function hideLocation() {

                            panel.hidden = true;

                            previousLocationKey = '';

                            if (activeRequest) {
                                activeRequest.abort();

                                activeRequest = null;
                            }
                        }


                        /*
                        |--------------------------------------------------------------------------
                        | Create or Update Map
                        |--------------------------------------------------------------------------
                        */

                        function updateMap(latitude, longitude, accuracy) {

                            if (!window.L) {

                                setStatus(
                                    'The map could not load. Your GPS coordinates remain available.',
                                    true
                                );

                                return;
                            }

                            const coordinates = [
                                latitude,
                                longitude
                            ];

                            if (!map) {

                                map = L.map(mapElement, {
                                    scrollWheelZoom: false,
                                    zoomControl: true,
                                });

                                L.tileLayer(
                                    'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
                                    {
                                        maxZoom: 19,

                                        attribution:
                                            '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
                                    }
                                ).addTo(map);

                                marker = L.marker(
                                    coordinates,
                                    {
                                        draggable: false,
                                    }
                                ).addTo(map);

                                accuracyCircle = L.circle(
                                    coordinates,
                                    {
                                        radius: accuracy,

                                        color: '#2563eb',

                                        weight: 2,

                                        fillColor: '#3b82f6',

                                        fillOpacity: 0.12,
                                    }
                                ).addTo(map);

                            } else {

                                marker.setLatLng(coordinates);

                                accuracyCircle.setLatLng(coordinates);

                                accuracyCircle.setRadius(accuracy);
                            }

                            map.setView(
                                coordinates,
                                17
                            );

                            window.setTimeout(
                                function () {
                                    map.invalidateSize();
                                },
                                100
                            );
                        }


                        /*
                        |--------------------------------------------------------------------------
                        | Reverse Geocode Current GPS Coordinates
                        |--------------------------------------------------------------------------
                        */

                        async function lookupAddress(latitude, longitude) {

                            if (!reverseUrl || !csrfToken) {

                                setStatus(
                                    'Address lookup configuration is unavailable.',
                                    true
                                );

                                return;
                            }

                            if (activeRequest) {
                                activeRequest.abort();
                            }

                            const request = new AbortController();

                            activeRequest = request;

                            resetAddress();

                            setStatus(
                                'Looking up your approximate address...'
                            );

                            try {

                                const response = await fetch(
                                    reverseUrl,
                                    {
                                        method: 'POST',

                                        credentials: 'same-origin',

                                        headers: {
                                            'Accept': 'application/json',

                                            'Content-Type': 'application/json',

                                            'X-CSRF-TOKEN': csrfToken,
                                        },

                                        body: JSON.stringify({
                                            latitude: latitude,

                                            longitude: longitude,
                                        }),

                                        signal: request.signal,
                                    }
                                );

                                const data = await response.json();

                                if (!response.ok || !data.success) {

                                    throw new Error(
                                        data.message
                                        || 'Unable to retrieve the address.'
                                    );
                                }

                                if (activeRequest !== request) {
                                    return;
                                }

                                const location = data.location || {};

                                cityElement.textContent =
                                    location.city || 'Not available';

                                barangayElement.textContent =
                                    location.barangay || 'Not available';

                                provinceElement.textContent =
                                    location.province || 'Not available';

                                addressElement.textContent =
                                    location.address
                                    || 'A readable address is not available for these coordinates.';

                                setStatus(
                                    'GPS location displayed. Address information is approximate.'
                                );

                            } catch (error) {

                                if (error.name === 'AbortError') {
                                    return;
                                }

                                if (activeRequest !== request) {
                                    return;
                                }

                                cityElement.textContent =
                                    'Not available';

                                barangayElement.textContent =
                                    'Not available';

                                provinceElement.textContent =
                                    'Not available';

                                addressElement.textContent =
                                    'Your GPS coordinates are available, but the address could not be retrieved.';

                                setStatus(
                                    error.message
                                    || 'Address lookup is temporarily unavailable.',
                                    true
                                );

                            } finally {

                                if (activeRequest === request) {
                                    activeRequest = null;
                                }

                            }
                        }


                        /*
                        |--------------------------------------------------------------------------
                        | Read Existing Verified GPS Values
                        |--------------------------------------------------------------------------
                        |
                        | This uses the same coordinates already captured
                        | by the attendance verification script.
                        |
                        | It does not request a second GPS position.
                        |
                        */

                        function syncVerifiedLocation() {

                            const isVerified =
                                gpsResult?.classList.contains('visible');

                            const hasLatitude =
                                latitudeInput?.value.trim() !== '';

                            const hasLongitude =
                                longitudeInput?.value.trim() !== '';

                            const hasAccuracy =
                                accuracyInput?.value.trim() !== '';

                            if (
                                !isVerified
                                || !hasLatitude
                                || !hasLongitude
                                || !hasAccuracy
                            ) {

                                hideLocation();

                                return;
                            }

                            const latitude = Number(
                                latitudeInput.value
                            );

                            const longitude = Number(
                                longitudeInput.value
                            );

                            const accuracy = Number(
                                accuracyInput.value
                            );

                            if (
                                !Number.isFinite(latitude)
                                || !Number.isFinite(longitude)
                                || !Number.isFinite(accuracy)
                                || latitude < -90
                                || latitude > 90
                                || longitude < -180
                                || longitude > 180
                                || accuracy < 0
                            ) {

                                hideLocation();

                                return;
                            }

                            const locationKey = [
                                latitude.toFixed(6),
                                longitude.toFixed(6),
                                accuracy.toFixed(1)
                            ].join(':');

                            if (
                                locationKey === previousLocationKey
                                && !panel.hidden
                            ) {
                                return;
                            }

                            previousLocationKey = locationKey;

                            panel.hidden = false;

                            accuracyElement.textContent =
                                accuracy.toFixed(1) + ' m';

                            updateMap(
                                latitude,
                                longitude,
                                accuracy
                            );

                            lookupAddress(
                                latitude,
                                longitude
                            );
                        }


                        /*
                        |--------------------------------------------------------------------------
                        | Watch Existing GPS Verification State
                        |--------------------------------------------------------------------------
                        |
                        | The original attendance script adds the
                        | "visible" class after successfully detecting GPS.
                        |
                        */

                        if (gpsResult) {

                            const observer = new MutationObserver(
                                function () {
                                    syncVerifiedLocation();
                                }
                            );

                            observer.observe(
                                gpsResult,
                                {
                                    attributes: true,

                                    attributeFilter: [
                                        'class'
                                    ],
                                }
                            );
                        }


                        /*
                        |--------------------------------------------------------------------------
                        | Handle GPS Refresh
                        |--------------------------------------------------------------------------
                        |
                        | The existing attendance button can refresh GPS.
                        | We wait until its location request finishes,
                        | then read the newly detected coordinates.
                        |
                        */

                        gpsButton?.addEventListener(
                            'click',
                            function () {

                                if (refreshTimer) {
                                    window.clearInterval(refreshTimer);
                                }

                                let checks = 0;

                                refreshTimer = window.setInterval(
                                    function () {

                                        checks++;

                                        if (
                                            !gpsButton.disabled
                                            || checks >= 100
                                        ) {

                                            window.clearInterval(
                                                refreshTimer
                                            );

                                            refreshTimer = null;

                                            syncVerifiedLocation();
                                        }

                                    },
                                    200
                                );
                            }
                        );


                        /*
                        |--------------------------------------------------------------------------
                        | Restore GPS Display After Validation Errors
                        |--------------------------------------------------------------------------
                        */

                        syncVerifiedLocation();

                    });

                }
            );

        </script>

    @endpush

@endonce