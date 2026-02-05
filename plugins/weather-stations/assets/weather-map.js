document.addEventListener("DOMContentLoaded", function () {

	// Initialize Map
	let map = L.map('map', {
		center: [55.6761, 12.5683], // Copenhagen
		zoom: 12,
		scrollWheelZoom: false
	});

	L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
		attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
	}).addTo(map);


	let markers = {};
	if (typeof weatherStations !== 'undefined' && Array.isArray(weatherStations.stations)) {
		weatherStations.stations.forEach(function (station) {
			let marker = L.marker([station.latitude, station.longitude]).addTo(map);
			marker.bindPopup(`<b>${station.title}</b>`);

			markers[station.id] = marker;

			marker.on('click', function () {
				fetchWeather(station.id);
			});
		});
	} else {
		console.error("weatherStations is not an array or is undefined", weatherStations);
	}


	let currentUnit = 'C';

	function convertTemperature(temp, unit) {
		if (unit === 'F') {
			return (temp * 9 / 5) + 32;
		}
		return temp;
	}

	function updateLinkActiveState(unit) {
		const celsiusLink = document.getElementById('celsiusLink');
		const fahrenheitLink = document.getElementById('fahrenheitLink');

		if (unit === 'C') {
			celsiusLink.classList.add('active');
			fahrenheitLink.classList.remove('active');
		} else {
			fahrenheitLink.classList.add('active');
			celsiusLink.classList.remove('active');
		}
	}

	document.getElementById('celsiusLink').addEventListener('click', function(e) {
		e.preventDefault();
		currentUnit = 'C';
		localStorage.setItem('tempUnit', 'C');
		updateLinkActiveState(currentUnit);
		updateWeatherDisplay(currentUnit);
	});

	document.getElementById('fahrenheitLink').addEventListener('click', function(e) {
		e.preventDefault();
		currentUnit = 'F';
		localStorage.setItem('tempUnit', 'F');
		updateLinkActiveState(currentUnit);
		updateWeatherDisplay(currentUnit);
	});

	function updateWeatherDisplay(unit) {
		const sidebar = document.querySelector(".sidebar");
		const weatherData = JSON.parse(localStorage.getItem('weatherData'));

		if (!weatherData) {
			sidebar.innerHTML = `<p class="error">No weather data available</p>`;
			return;
		}

		const weather = weatherData.data;
		const stationId = weatherData.stationId;
		const station = weatherStations.stations.find(s => s.id === stationId);

		if (!station) {
			console.error("Station not found");
			sidebar.innerHTML = `<p class="error">Station not found</p>`;
			return;
		}

		document.querySelector('.sidebar-title').style.display = 'none';
		document.querySelector('.weather-info-toggle').style.display = 'block';
		document.querySelector('.weather-info').style.display = 'block';
		document.querySelector('.loading').style.display = 'none';

		document.querySelector('.station-title').textContent = station.title;
		document.querySelector('.weather-description').textContent = weather.weather[0].description;

		const celsiusTemp = convertTemperature(weather.main.temp, 'C').toFixed(1);
		const fahrenheitTemp = convertTemperature(weather.main.temp, 'F').toFixed(1);
		const celsiusFeelsLike = convertTemperature(weather.main.feels_like, 'C').toFixed(1);
		const fahrenheitFeelsLike = convertTemperature(weather.main.feels_like, 'F').toFixed(1);

		document.querySelector('.celsius .temp').textContent = celsiusTemp;
		document.querySelector('.celsius .feels-like').textContent = celsiusFeelsLike;
		document.querySelector('.fahrenheit .temp').textContent = fahrenheitTemp;
		document.querySelector('.fahrenheit .feels-like').textContent = fahrenheitFeelsLike;

		document.querySelector('.celsius .unit').textContent = '°C';
		document.querySelector('.fahrenheit .unit').textContent = '°F';

		document.querySelector('.pressure').textContent = weather.main.pressure;
		document.querySelector('.humidity').textContent = weather.main.humidity;

		if (unit === 'C') {
			document.querySelector('.celsius').style.display = 'block';
			document.querySelector('.fahrenheit').style.display = 'none';
		} else {
			document.querySelector('.celsius').style.display = 'none';
			document.querySelector('.fahrenheit').style.display = 'block';
		}
	}



	function fetchWeather(stationId) {
		console.log("Fetching weather for station:", stationId);

		const sidebar = document.querySelector(".sidebar");
		if (!sidebar) {
			console.error("Sidebar element not found!");
			return;
		}

		document.querySelector('.loading').style.display = 'block';
		document.querySelector('.weather-info').style.display = 'none';
		document.querySelector('.sidebar-title').style.display = 'none';
		document.querySelector('.weather-info-toggle').style.display = 'none';

		fetch(weatherStations.ajax_url, {
			method: "POST",
			headers: { "Content-Type": "application/x-www-form-urlencoded" },
			body: new URLSearchParams({ action: "get_weather_data", station_id: stationId })
		})
			.then(response => response.json())
			.then(data => {
				console.log("Weather API Response:", data);

				if (data.success) {
					const weather = data.data;

					localStorage.setItem('weatherData', JSON.stringify({
						data: weather,
						stationId: stationId
					}));

					displayWeather(weather, stationId);
				} else {
					sidebar.innerHTML = `<p class="error">${data.message || "Failed to load weather data"}</p>`;
				}
			})
			.catch(error => {
				console.error("Error fetching weather data:", error);
				sidebar.innerHTML = `<p class="error">Error loading data</p>`;
			});
	}

	function displayWeather(weather, stationId) {
		const station = weatherStations.stations.find(s => s.id === stationId);

		document.querySelector('.weather-info').style.display = 'block';
		document.querySelector('.weather-info-toggle').style.display = 'block';
		document.querySelector('.loading').style.display = 'none';

		document.querySelector('.station-title').textContent = station.title;
		document.querySelector('.weather-description').textContent = weather.weather[0].description;

		const celsiusTemp = weather.main.temp.toFixed(1);
		const fahrenheitTemp = convertTemperature(weather.main.temp, 'F').toFixed(1);
		const celsiusFeelsLike = weather.main.feels_like.toFixed(1);
		const fahrenheitFeelsLike = convertTemperature(weather.main.feels_like, 'F').toFixed(1);

		document.querySelector('.celsius .temp').textContent = celsiusTemp;
		document.querySelector('.fahrenheit .temp').textContent = fahrenheitTemp;
		document.querySelector('.celsius .feels-like').textContent = celsiusFeelsLike;
		document.querySelector('.fahrenheit .feels-like').textContent = fahrenheitFeelsLike;

		document.querySelector('.celsius .unit').textContent = '°C';
		document.querySelector('.fahrenheit .unit').textContent = '°F';

		document.querySelector('.pressure').textContent = weather.main.pressure;
		document.querySelector('.humidity').textContent = weather.main.humidity;
	}

	// Haversine formula to calculate the distance between two lat/lng points
	function haversine(lat1, lon1, lat2, lon2) {
		const R = 6371; // Earth radius in km
		const dLat = (lat2 - lat1) * Math.PI / 180;
		const dLon = (lon2 - lon1) * Math.PI / 180;
		const a = Math.sin(dLat / 2) * Math.sin(dLat / 2) +
			Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) *
			Math.sin(dLon / 2) * Math.sin(dLon / 2);
		const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
		return R * c; // Distance in km
	}

	// Click on a map to find the closest weather station
	map.on('click', function (e) {
		let clickedLat = e.latlng.lat;
		let clickedLng = e.latlng.lng;
		let closestStation = null;
		let minDistance = Infinity;

		weatherStations.stations.forEach(function (station) {
			let distance = haversine(clickedLat, clickedLng, station.latitude, station.longitude);
			if (distance < minDistance) {
				minDistance = distance;
				closestStation = station;
			}
		});

		if (closestStation) {
			map.setView([closestStation.latitude, closestStation.longitude], 14);
			history.pushState({}, '', '/map#' + closestStation.id);

			let closestMarker = L.marker([closestStation.latitude, closestStation.longitude]).addTo(map);
			closestMarker.bindPopup("<b>" + closestStation.title + "</b>").openPopup();

			fetchWeather(closestStation.id);
		}
	});


	// Find station ID from URL and update the sidebar
	let stationIdFromURL = window.location.hash.replace('#', '');
	if (stationIdFromURL) {
		fetchWeather(stationIdFromURL);

		const marker = markers[stationIdFromURL];
		if (marker) {
			marker.openPopup();
			map.setView(marker.getLatLng(), 14);
		}

		const mapSection = document.getElementById("map");
		if (mapSection) {
			mapSection.scrollIntoView({ behavior: "smooth", block: "start" });
		}
	}

	document.querySelectorAll(".weather-station").forEach(station => {
		station.addEventListener("click", function () {
			const stationId = this.getAttribute("data-station-id");
			fetchWeather(stationId);
		});
	});

});
