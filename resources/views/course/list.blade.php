<x-layouts.app title="Courses">
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-semibold text-gray-900">Courses</h1>
            <p class="mt-1 text-sm text-gray-500">Browse, search and manage the courses offered by the institute.</p>
        </div>
        <a href="{{ route('courses.create') }}"
           class="inline-flex items-center justify-center rounded-md bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700">
            Add Course
        </a>
    </div>

    <div class="mb-4">
        <label for="course-search" class="mb-1 block text-sm font-medium text-gray-700">Search Courses</label>
        <input
            type="search"
            id="course-search"
            placeholder="Search by course name..."
            class="block w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/40 sm:max-w-sm"
        >
    </div>

    <div class="overflow-x-auto rounded-lg border border-gray-200 bg-white shadow-sm">
        <table class="w-full min-w-[800px] text-left text-sm">
            <thead class="bg-gray-50 text-xs uppercase text-gray-500">
                <tr>
                    <th class="px-4 py-3 font-semibold">ID</th>
                    <th class="px-4 py-3 font-semibold">Name</th>
                    <th class="px-4 py-3 font-semibold">Duration</th>
                    <th class="px-4 py-3 font-semibold">Fee</th>
                    <th class="px-4 py-3 font-semibold">Difficulty</th>
                    <th class="px-4 py-3 font-semibold">Active</th>
                    @if(auth()->user()->role === 'admin')
                        <th class="px-4 py-3 font-semibold">Owner</th>
                    @endif
                    <th class="px-4 py-3 font-semibold">Actions</th>
                </tr>
            </thead>
            <tbody id="course-results" class="divide-y divide-gray-200">
                @forelse($courses as $course)
                    <tr class="hover:bg-gray-50">
                        <td class="whitespace-nowrap px-4 py-3">{{ $course->id }}</td>
                        <td class="px-4 py-3 font-medium text-gray-900">{{ $course->name }}</td>
                        <td class="whitespace-nowrap px-4 py-3">{{ $course->duration }} weeks</td>
                        <td class="whitespace-nowrap px-4 py-3">Rs. {{ number_format($course->fee, 2) }}</td>
                        <td class="whitespace-nowrap px-4 py-3">{{ $course->difficulty }}</td>
                        <td class="whitespace-nowrap px-4 py-3">{{ $course->is_active ? 'Yes' : 'No' }}</td>
                        @if(auth()->user()->role === 'admin')
                            <td class="whitespace-nowrap px-4 py-3">{{ $course->user->name }} (ID {{ $course->user_id }})</td>
                        @endif
                        <td class="whitespace-nowrap px-4 py-3">
                            <div class="flex items-center gap-3">
                                <a href="{{ route('courses.show', $course) }}" class="font-medium text-blue-600 hover:text-blue-800">View</a>
                                <a href="{{ route('courses.edit', $course) }}" class="font-medium text-blue-600 hover:text-blue-800">Edit</a>
                                <x-delete-form :action="route('courses.destroy', $course)" />
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ auth()->user()->role === 'admin' ? 8 : 7 }}" class="px-4 py-6 text-center text-gray-500">No courses found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <script>
        const searchInput = document.querySelector('#course-search');
        const courseResults = document.querySelector('#course-results');
        const searchUrl = @json(route('courses.search'));
        const courseBaseUrl = @json(url('courses'));
        const isAdmin = @json(auth()->user()->role === 'admin');
        const columnCount = isAdmin ? 8 : 7;
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

        const cellClass = 'whitespace-nowrap px-4 py-3';
        const messageCellClass = 'px-4 py-6 text-center text-gray-500';
        const errorCellClass = 'px-4 py-6 text-center text-red-600';
        const linkClass = 'font-medium text-blue-600 hover:text-blue-800';
        const deleteButtonClass = 'cursor-pointer rounded-md bg-red-600 px-3 py-1.5 text-sm font-medium text-white hover:bg-red-700';

        let searchTimeout;
        let courseController = null;

        function escapeHtml(value) {
            return String(value ?? '').replace(/[&<>"']/g, function (ch) {
                return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch];
            });
        }

        async function searchCourses(search) {
            const params = new URLSearchParams({ search: search.trim() });

            if (courseController) {
                courseController.abort();
            }
            courseController = new AbortController();

            try {
                const response = await fetch(`${searchUrl}?${params}`, {
                    signal: courseController.signal,
                    headers: { 'Accept': 'application/json' },
                });

                if (!response.ok) {
                    throw new Error(`Server returned status ${response.status}`);
                }

                const data = await response.json();

                if (data.courses.length === 0) {
                    courseResults.innerHTML =
                        `<tr><td colspan="${columnCount}" class="${messageCellClass}">No courses found.</td></tr>`;
                    return;
                }

                courseResults.innerHTML = data.courses.map(buildTableRow).join('');
            } catch (error) {
                if (error.name === 'AbortError') {
                    return;
                }

                console.error(error);
                courseResults.innerHTML =
                    `<tr><td colspan="${columnCount}" class="${errorCellClass}">Could not load courses. Please try again.</td></tr>`;
            }
        }

        searchInput.addEventListener('input', function () {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(function () {
                searchCourses(searchInput.value);
            }, 300);
        });

        function buildTableRow(course) {
            const ownerCell = isAdmin ? `<td class="${cellClass}">${escapeHtml(course.owner)}</td>` : '';

            return `
                <tr class="hover:bg-gray-50">
                    <td class="${cellClass}">${escapeHtml(course.id)}</td>
                    <td class="px-4 py-3 font-medium text-gray-900">${escapeHtml(course.name)}</td>
                    <td class="${cellClass}">${escapeHtml(course.duration)} weeks</td>
                    <td class="${cellClass}">Rs. ${Number(course.fee).toFixed(2)}</td>
                    <td class="${cellClass}">${escapeHtml(course.difficulty)}</td>
                    <td class="${cellClass}">${course.is_active ? 'Yes' : 'No'}</td>
                    ${ownerCell}
                    <td class="${cellClass}">
                        <div class="flex items-center gap-3">
                            <a href="${courseBaseUrl}/${course.id}" class="${linkClass}">View</a>
                            <a href="${courseBaseUrl}/${course.id}/edit" class="${linkClass}">Edit</a>
                            <form action="${courseBaseUrl}/${course.id}" method="POST" class="inline"
                                  onsubmit="return confirm('Are you sure you want to delete this record?')">
                                <input type="hidden" name="_token" value="${csrfToken}" autocomplete="off">
                                <input type="hidden" name="_method" value="DELETE">
                                <button type="submit" class="${deleteButtonClass}">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
            `;
        }
    </script>
</x-layouts.app>