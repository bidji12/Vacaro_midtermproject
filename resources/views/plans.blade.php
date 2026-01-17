<x-layouts.app :title="__('Plans Management')">
    <div class="flex h-full w-full flex-1 flex-col gap-4 rounded-xl">
        <!-- Stats Cards -->
        @if (session('success'))
            <div id="success-message"
                class="rounded-lg bg-green-100 p-4 text-sm text-green-800 dark:bg-green-900 dark:text-green-300"
                role="alert">
                {{ session('success') }}
            </div>

            <script>
                setTimeout(() => {
                    const msg = document.getElementById('success-message');
                    if (msg) {
                        msg.classList.add('opacity-0');
                        setTimeout(() => msg.remove(), 500);
                    }
                }, 3000);
            </script>
        @endif

        <!-- Student Management Section -->
        <div
            class="relative h-full flex-1 overflow-hidden rounded-2xl bg-gradient-to-br from-indigo-50 via-purple-50 to-pink-50 p-6 shadow-lg">

            <div class="flex h-full flex-col gap-6">
                <!-- Add New Plan Form -->
                <div class="rounded-xl bg-white/80 backdrop-blur-md p-6 shadow-md border border-gray-200">
                    <h2 class="mb-4 text-xl font-semibold text-indigo-700">Add New Plan</h2>
                    <form method="POST" action="{{ route('plans.store') }}" class="grid gap-4 md:grid-cols-2">
                        @csrf
                        <div>
                            <label for="name" class="mb-2 block text-sm font-medium text-gray-600">Plan Name</label>
                            <input type="text" name="name" id="name"
                                class="w-full rounded-lg border text-black border-gray-300 bg-white px-4 py-2 text-sm focus:border-indigo-500 focus:ring-1 focus:ring-indigo-300">
                            @error('name')
                                <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="price" class="mb-2 block text-sm font-medium text-gray-600">Price
                                (PHP)</label>
                            <input type="number" step="0.01" name="price"
                                class="w-full rounded-lg border text-black border-gray-300 bg-white px-4 py-2 text-sm focus:border-indigo-500 focus:ring-1 focus:ring-indigo-300">
                            @error('price')
                                <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="duration_days" class="mb-2 block text-sm font-medium text-gray-600">Duration
                                (Days)</label>
                            <input type="number" name="duration_days"
                                class="w-full rounded-lg border text-black border-gray-300 bg-white px-4 py-2 text-sm focus:border-indigo-500 focus:ring-1 focus:ring-indigo-300">
                            @error('duration_days')
                                <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="md:col-span-2">
                            <button type="submit"
                                class="w-full rounded-lg bg-indigo-600 px-6 py-2 text-white font-medium shadow-sm hover:bg-indigo-700 transition-colors">
                                Add Plan
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Plan List Table -->
                <div
                    class="flex-1 overflow-auto rounded-xl bg-white/80 backdrop-blur-md p-4 shadow-md border border-gray-200">
                    <h2 class="mb-4 text-xl font-semibold text-indigo-700">Plan List</h2>
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-full text-sm text-gray-700">
                            <thead>
                                <tr class="bg-indigo-100 text-indigo-800">
                                    <th class="px-4 py-3 text-left font-medium">#</th>
                                    <th class="px-4 py-3 text-left font-medium">Plan Name</th>
                                    <th class="px-4 py-3 text-left font-medium">Price (PHP)</th>
                                    <th class="px-4 py-3 text-left font-medium">Duration (Days)</th>
                                    <th class="px-4 py-3 text-left font-medium">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                @foreach ($plans as $plan)
                                    <tr class="hover:bg-indigo-50 transition-colors">
                                        <td class="px-4 py-3">{{ $loop->iteration }}</td>
                                        <td class="px-4 py-3">{{ $plan->name }}</td>
                                        <td class="px-4 py-3">₱{{ number_format($plan->price, 2) }}</td>
                                        <td class="px-4 py-3">{{ $plan->duration_days }} days</td>
                                        <td class="flex gap-2 px-4 py-3">
                                            <button onclick="openEditPlanModal({{ json_encode($plan) }})"
                                                class="text-indigo-600 hover:text-indigo-800 font-medium">Edit</button>
                                            <form method="POST" action="{{ route('plans.destroy', $plan) }}"
                                                onsubmit="return confirm('Are you sure you want to delete this plan?');">
                                                @csrf
                                                <button type="submit"
                                                    class="text-red-600 hover:text-red-800 font-medium">Delete</button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- EDIT PLAN MODAL -->
        <div id="edit-plan-modal"
            class="fixed inset-0 z-50 hidden flex items-center justify-center bg-black/40 backdrop-blur-sm">
            <div
                class="w-full max-w-2xl rounded-2xl bg-gradient-to-br from-indigo-50 via-purple-50 to-pink-50 p-6 shadow-lg border border-gray-200">
                <h2 class="mb-4 text-xl font-semibold text-indigo-700">Edit Plan</h2>

                <form id="edit-plan-form" method="POST">
                    @csrf
                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <label for="edit_plan_name" class="mb-2 block text-sm font-medium text-gray-700">Plan
                                Name</label>
                            <input type="text" id="edit_plan_name" name="name" required
                                class="w-full rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm focus:border-indigo-500 focus:ring-1 focus:ring-indigo-300">
                            @error('name')
                                <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="edit_plan_price" class="mb-2 block text-sm font-medium text-gray-700">Price
                                (PHP)</label>
                            <input type="number" step="0.01" id="edit_plan_price" name="price" required
                                class="w-full rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm focus:border-indigo-500 focus:ring-1 focus:ring-indigo-300">
                            @error('price')
                                <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="edit_plan_duration_days"
                                class="mb-2 block text-sm font-medium text-gray-700">Duration (Days)</label>
                            <input type="number" id="edit_plan_duration_days" name="duration_days" required
                                class="w-full rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm focus:border-indigo-500 focus:ring-1 focus:ring-indigo-300">
                            @error('duration_days')
                                <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="mt-6 flex justify-end gap-3">
                        <button type="button" onclick="closeEditPlanModal()"
                            class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100 transition-colors">
                            Cancel
                        </button>

                        <button type="submit"
                            class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700 transition-colors">
                            Update Plan
                        </button>
                    </div>
                </form>
            </div>
        </div>


        <script>
            function openEditPlanModal(plan) {
                const form = document.getElementById('edit-plan-form');
                form.action = `/plans/${plan.id}/update`;

                document.getElementById('edit_plan_name').value = plan.name;
                document.getElementById('edit_plan_price').value = plan.price;
                document.getElementById('edit_plan_duration_days').value = plan.duration_days;

                toggleModal('edit-plan-modal');
            }

            function closeEditPlanModal() {
                toggleModal('edit-plan-modal');
            }
        </script>
</x-layouts.app>
