<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>スケジュールカレンダー - {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script src='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/index.global.min.js'></script>
</head>
<body class="bg-gray-50">
    <div class="min-h-screen">
        <!-- Header -->
        <header class="bg-gradient-to-r from-blue-600 via-indigo-600 to-purple-600 shadow-lg">
            <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
                <div class="flex justify-between items-center">
                    <div>
                        <h1 class="text-3xl font-bold text-white">📅 スケジュールカレンダー</h1>
                        <p class="mt-1 text-sm text-white">Schedule Calendar</p>
                    </div>
                    <div>
                        <a href="{{ route('tenant.dashboard') }}" class="text-sm bg-white text-blue-700 hover:bg-blue-50 px-4 py-2 rounded-lg font-bold transition-all duration-200 shadow-md hover:shadow-lg">
                            ← ダッシュボード
                        </a>
                    </div>
                </div>
            </div>
        </header>

        <main>
            <div class="max-w-7xl mx-auto py-6 sm:px-6 lg:px-8">
                <!-- Success Message -->
                @if(session('success'))
                    <div class="mb-6 rounded-md bg-green-50 p-4">
                        <div class="flex">
                            <div class="flex-shrink-0">
                                <svg class="h-5 w-5 text-green-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                                </svg>
                            </div>
                            <div class="ml-3">
                                <p class="text-sm font-medium text-green-800">{{ session('success') }}</p>
                            </div>
                        </div>
                    </div>
                @endif

                <!-- Filters and Actions -->
                <div class="bg-white rounded-xl shadow-lg p-4 mb-6">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center space-x-4">
                            <div>
                                <label for="typeFilter" class="block text-sm font-medium text-gray-700 mb-1">表示タイプ</label>
                                <select id="typeFilter" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                                    <option value="">すべて</option>
                                    <option value="class">クラス</option>
                                    <option value="event">イベント</option>
                                    <option value="reservation">予約</option>
                                </select>
                            </div>
                            @if(Auth::user()->hasRole('student') || Auth::user()->hasRole('teacher'))
                            <div class="flex items-center space-x-2">
                                <label class="inline-flex items-center cursor-pointer">
                                    <input type="checkbox" id="myClassesOnly" class="sr-only peer">
                                    <div class="relative w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-blue-300 rounded-full peer peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
                                    <span class="ms-3 text-sm font-medium text-gray-700">自分のクラスのみ</span>
                                </label>
                            </div>
                            @endif
                        </div>
                        @if(Auth::user()->hasRole('company_admin') || Auth::user()->hasRole('system_admin') || Auth::user()->hasRole('teacher'))
                        <div class="flex items-center space-x-3">
                            <a href="{{ route('schedules.instances.create') }}" class="px-4 py-2 bg-gradient-to-r from-green-600 to-emerald-600 text-white rounded-lg font-bold hover:shadow-lg transition-all">
                                📌 単発スケジュール
                            </a>
                            <a href="{{ route('schedules.templates.create') }}" class="px-4 py-2 bg-gradient-to-r from-blue-600 to-indigo-600 text-white rounded-lg font-bold hover:shadow-lg transition-all">
                                📅 繰り返しスケジュール
                            </a>
                        </div>
                        @endif
                    </div>
                </div>

                <!-- Calendar -->
                <div class="bg-white rounded-xl shadow-lg p-6">
                    <div id="calendar"></div>
                </div>

                <!-- Event Details Modal (Simple) -->
                <div id="eventModal" class="hidden fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center">
                    <div class="bg-white rounded-xl shadow-2xl p-6 max-w-2xl w-full mx-4">
                        <div class="flex justify-between items-start mb-4">
                            <h2 id="modalTitle" class="text-2xl font-bold text-gray-900"></h2>
                            <button onclick="closeModal()" class="text-gray-400 hover:text-gray-600">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                </svg>
                            </button>
                        </div>
                        <div id="modalContent" class="space-y-3">
                            <!-- Content will be inserted here by JavaScript -->
                        </div>
                        <div class="mt-6 flex justify-end space-x-3">
                            <button onclick="closeModal()" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300">
                                閉じる
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const calendarEl = document.getElementById('calendar');
            const typeFilter = document.getElementById('typeFilter');
            const myClassesOnlyToggle = document.getElementById('myClassesOnly');

            const calendar = new FullCalendar.Calendar(calendarEl, {
                initialView: 'dayGridMonth',
                headerToolbar: {
                    left: 'prev,next today',
                    center: 'title',
                    right: 'dayGridMonth,timeGridWeek,timeGridDay,listWeek'
                },
                locale: 'ja',
                buttonText: {
                    today: '今日',
                    month: '月',
                    week: '週',
                    day: '日',
                    list: 'リスト'
                },
                height: 'auto',
                events: function(info, successCallback, failureCallback) {
                    const type = typeFilter.value;
                    const myClassesOnly = myClassesOnlyToggle ? myClassesOnlyToggle.checked : false;
                    let url = `/api/schedules/calendar?start=${encodeURIComponent(info.startStr)}&end=${encodeURIComponent(info.endStr)}`;

                    if (type) {
                        url += `&type=${encodeURIComponent(type)}`;
                    }

                    if (myClassesOnly) {
                        url += `&my_classes_only=1`;
                    }

                    fetch(url, {
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                        }
                    })
                    .then(response => response.json())
                    .then(data => {
                        successCallback(data);
                    })
                    .catch(error => {
                        console.error('Error fetching events:', error);
                        failureCallback(error);
                    });
                },
                eventClick: function(info) {
                    showEventDetails(info.event);
                },
                eventTimeFormat: {
                    hour: '2-digit',
                    minute: '2-digit',
                    meridiem: false
                }
            });

            calendar.render();

            // Refresh calendar when filter changes
            typeFilter.addEventListener('change', function() {
                calendar.refetchEvents();
            });

            // Refresh calendar when my classes only toggle changes
            if (myClassesOnlyToggle) {
                myClassesOnlyToggle.addEventListener('change', function() {
                    calendar.refetchEvents();
                });
            }

            window.showEventDetails = function(event) {
                const props = event.extendedProps;

                document.getElementById('modalTitle').textContent = event.title;

                let content = `
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <p class="text-sm text-gray-500">開始時刻</p>
                            <p class="font-medium">${event.start.toLocaleString('ja-JP')}</p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500">ステータス</p>
                            <p class="font-medium">${props.status_display}</p>
                        </div>
                `;

                if (props.location) {
                    content += `
                        <div>
                            <p class="text-sm text-gray-500">場所</p>
                            <p class="font-medium">${props.location}</p>
                        </div>
                    `;
                }

                if (props.instructor) {
                    content += `
                        <div>
                            <p class="text-sm text-gray-500">講師</p>
                            <p class="font-medium">${props.instructor}</p>
                        </div>
                    `;
                }

                if (props.participants.max) {
                    content += `
                        <div>
                            <p class="text-sm text-gray-500">参加者</p>
                            <p class="font-medium">${props.participants.current} / ${props.participants.max}人</p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500">空き</p>
                            <p class="font-medium">${props.participants.available}人</p>
                        </div>
                    `;
                }

                content += '</div>';

                document.getElementById('modalContent').innerHTML = content;
                document.getElementById('eventModal').classList.remove('hidden');
            };

            window.closeModal = function() {
                document.getElementById('eventModal').classList.add('hidden');
            };
        });
    </script>
</body>
</html>
