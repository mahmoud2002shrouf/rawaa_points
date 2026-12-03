// Maps of the admin panel, built on Leaflet (loaded before this file).
(() => {
    const COLOURS = { picked: '#0284c7', ok: '#16a34a', alert: '#dc2626', empty: '#71717a' }

    // An inline pin, so no marker images have to be published.
    const pin = (colour) => L.divIcon({
        className: 'rawaa-pin',
        iconSize: [28, 40],
        iconAnchor: [14, 40],
        popupAnchor: [0, -36],
        html: `<svg width="28" height="40" viewBox="0 0 28 40" aria-hidden="true">
            <path d="M14 1C6.8 1 1 6.8 1 14c0 9.8 13 25 13 25s13-15.2 13-25C27 6.8 21.2 1 14 1z" fill="${colour}" stroke="#fff" stroke-width="1.5"/>
            <circle cx="14" cy="14" r="5" fill="#fff"/>
        </svg>`,
    })

    const createMap = (element, settings) => {
        const map = L.map(element).setView([settings.latitude, settings.longitude], settings.zoom)

        L.tileLayer(settings.tiles, { maxZoom: 19, attribution: settings.attribution }).addTo(map)

        // Maps created inside a window or a hidden section have no size until they are shown.
        const observer = new ResizeObserver(() => map.invalidateSize())
        observer.observe(element)

        return { map, observer }
    }

    const coordinates = (latitude, longitude) => {
        if (latitude === null || latitude === '' || longitude === null || longitude === '') {
            return null
        }

        const point = [Number(latitude), Number(longitude)]
        const valid = Number.isFinite(point[0]) && Number.isFinite(point[1]) && Math.abs(point[0]) <= 90 && Math.abs(point[1]) <= 180

        return valid ? point : null
    }

    window.rawaaMapPicker = ({ latitude, longitude, map: settings, messages }) => {
        // Leaflet objects stay outside Alpine's reactive proxy, which would break them.
        let leaflet = null
        let marker = null

        return {
            latitude,
            longitude,
            error: '',
            locating: false,

            init() {
                leaflet = createMap(this.$refs.map, settings)
                leaflet.map.on('click', (event) => this.choose(event.latlng))

                this.draw(true)
                this.$watch('latitude', () => this.draw(false))
                this.$watch('longitude', () => this.draw(false))
            },

            destroy() {
                leaflet?.observer.disconnect()
                leaflet?.map.remove()
                leaflet = marker = null
            },

            choose(latlng) {
                const point = latlng.wrap()

                this.error = ''
                this.latitude = point.lat.toFixed(7)
                this.longitude = point.lng.toFixed(7)
            },

            draw(centre) {
                const point = coordinates(this.latitude, this.longitude)

                if (point === null) {
                    marker?.remove()
                    marker = null

                    return
                }

                if (marker === null) {
                    marker = L.marker(point, { draggable: true, icon: pin(COLOURS.picked) }).addTo(leaflet.map)
                    marker.on('dragend', () => this.choose(marker.getLatLng()))
                } else {
                    marker.setLatLng(point)
                }

                if (centre) {
                    leaflet.map.setView(point, 15)
                } else if (!leaflet.map.getBounds().contains(point)) {
                    leaflet.map.panTo(point)
                }
            },

            locate() {
                this.error = ''

                if (!navigator.geolocation) {
                    this.error = messages.unsupported

                    return
                }

                this.locating = true

                navigator.geolocation.getCurrentPosition(
                    (position) => {
                        this.locating = false

                        if (leaflet === null) {
                            return
                        }

                        const latlng = L.latLng(position.coords.latitude, position.coords.longitude)
                        this.choose(latlng)
                        leaflet.map.setView(latlng, 17)
                    },
                    (failure) => {
                        this.locating = false
                        this.error = failure.code === failure.PERMISSION_DENIED ? messages.denied : messages.unavailable
                    },
                    { enableHighAccuracy: true, timeout: 15000 },
                )
            },
        }
    }

    // Names come from users and devices, so the popup is built from text nodes, never from HTML.
    const element = (tag, text, parent) => {
        const node = document.createElement(tag)
        node.textContent = text
        parent.appendChild(node)

        return node
    }

    const link = (label, url, parent) => {
        const node = element('a', label, parent)
        node.href = url
        node.dir = 'auto'

        return node
    }

    const popup = (location) => {
        const root = document.createElement('div')
        root.className = 'rawaa-popup'
        root.dir = document.documentElement.dir || 'ltr'

        link(location.name, location.url, root)

        const list = element('ul', '', root)

        for (const sensor of location.sensors) {
            const item = element('li', '', list)
            link(sensor.name, sensor.url, item)
            element('small', sensor.details, item).className = sensor.ok ? '' : 'rawaa-alert'
        }

        return root
    }

    window.rawaaLocationsMap = ({ markers, map: settings }) => {
        let leaflet = null

        return {
            init() {
                leaflet = createMap(this.$refs.map, settings)

                for (const location of markers) {
                    L.marker([location.latitude, location.longitude], { icon: pin(COLOURS[location.state]), title: location.name })
                        .bindPopup(popup(location))
                        .addTo(leaflet.map)
                }

                if (markers.length > 0) {
                    // Without animation: an animated first view stays half-way in a tab that is not being painted.
                    leaflet.map.fitBounds(markers.map((location) => [location.latitude, location.longitude]), { padding: [48, 48], maxZoom: 15, animate: false })
                }
            },

            destroy() {
                leaflet?.observer.disconnect()
                leaflet?.map.remove()
                leaflet = null
            },
        }
    }
})()
