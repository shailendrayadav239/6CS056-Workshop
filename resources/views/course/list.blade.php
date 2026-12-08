<x-layouts.app title="Courses">
    <h1>Courses</h1>

    <a href="{{ route('courses.create') }}" class="btn">Create Course</a>

    <div class="form-group" style="margin-top: 16px;">
        <label for="course-search">Search Courses</label>
        <input
            type="search"
            id="course-search"
            placeholder="Search by course name..."
        >
    </div>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Duration</th>
                <th>Fee</th>
                <th>Difficulty</th>
                <th>Active</th>
                @if(auth()->user()->role === 'admin')
                    <th>Owner</th>
                @endif
                <th>Actions</th>
            </tr>
        </thead>
        <tbody id="course-results">
            @forelse($courses as $course)
                <tr>
                    <td>{{ $course->id }}</td>
                    <td>{{ $course->name }}</td>
                    <td>{{ $course->duration }} weeks</td>
                    <td>Rs. {{ number_format($course->fee, 2) }}</td>
                    <td>{{ $course->difficulty }}</td>
                    <td>{{ $course->is_active ? 'Yes' : 'No' }}</td>
                    @if(auth()->user()->role === 'admin')
                        <td>{{ $course->user->name }} (ID {{ $course->user_id }})</td>
                    @endif
                    <td>
                        <a href="{{ route('courses.show', $course) }}">View</a>
                        <a href="{{ route('courses.edit', $course) }}">Edit</a>
                        <x-delete-form :action="route('courses.destroy', $course)" />
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ auth()->user()->role === 'admin' ? 8 : 7 }}">No courses found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <script>
        const searchInput = document.querySelector('#course-search');
        const courseResults = document.querySelector('#course-results');
        const searchUrl = @json(route('courses.search'));
        const courseBaseUrl = @json(url('courses'));
        const isAdmin = @json(auth()->user()->role === 'admin');
        const columnCount = isAdmin ? 8 : 7;
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

        let searchTimeout;
        let courseController = null;

        // Prevents HTML injection when building rows from server data
        function escapeHtml(value) {
            return String(value ?? '').replace(/[&<>"']/g, function (ch) {
                return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch];
            });
        }

        async function searchCourses(search) {
            const params = new URLSearchParams({ search: search.trim() });

            // Cancel the previous request so an old response can't overwrite a newer one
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
                        `<tr><td colspan="${columnCount}">No courses found.</td></tr>`;
                    return;
                }

                courseResults.innerHTML = data.courses.map(buildTableRow).join('');
            } catch (error) {
                if (error.name === 'AbortError') {
                    return; // cancelled on purpose, not a real error
                }

                console.error(error);
                courseResults.innerHTML =
                    `<tr><td colspan="${columnCount}" class="error">Could not load courses. Please try again.</td></tr>`;
            }
        }

        // Debounce: wait 300 ms after the user stops typing
        searchInput.addEventListener('input', function () {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(function () {
                searchCourses(searchInput.value);
            }, 300);
        });

        function buildTableRow(course) {
            const ownerCell = isAdmin ? `<td>${escapeHtml(course.owner)}</td>` : '';

            return `
                <tr>
                    <td>${escapeHtml(course.id)}</td>
                    <td>${escapeHtml(course.name)}</td>
                    <td>${escapeHtml(course.duration)} weeks</td>
                    <td>Rs. ${Number(course.fee).toFixed(2)}</td>
                    <td>${escapeHtml(course.difficulty)}</td>
                    <td>${course.is_active ? 'Yes' : 'No'}</td>
                    ${ownerCell}
                    <td>
                        <a href="${courseBaseUrl}/${course.id}">View</a>
                        <a href="${courseBaseUrl}/${course.id}/edit">Edit</a>
                        <form action="${courseBaseUrl}/${course.id}" method="POST" class="inline-form"
                              onsubmit="return confirm('Are you sure you want to delete this record?')">
                            <input type="hidden" name="_token" value="${csrfToken}" autocomplete="off">
                            <input type="hidden" name="_method" value="DELETE">
                            <button type="submit" class="btn">Delete</button>
                        </form>
                    </td>
                </tr>
            `;
        }
    </script>
</x-layouts.app>