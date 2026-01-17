<x-layouts.app :title="__('Member Trash')">
    <div class="space-y-6">

        {{-- Success Message --}}
        @if(session('success'))
            <div
                class="rounded-lg bg-teal-50 p-4 text-sm text-teal-700 border border-teal-200
                       dark:bg-teal-900/40 dark:text-teal-300 dark:border-teal-800"
                x-data="{ show:true }"
                x-show="show"
                x-init="setTimeout(() => show = false, 3000)">
                {{ session('success') }}
            </div>
        @endif

        {{-- Header --}}
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-teal-600 dark:text-teal-400">
                    Member Trash
                </h1>
                <p class="mt-1 text-sm text-stone-600 dark:text-stone-400">
                    Restore or permanently delete members
                </p>
            </div>
            <a href="{{ route('dashboard') }}"
               class="rounded-lg bg-teal-600 px-4 py-2 text-sm font-medium text-white hover:bg-teal-700">
                Back to Members
            </a>
        </div>

        {{-- Summary Card --}}
        <div class="rounded-xl border border-teal-200 bg-teal-50 p-5 shadow-sm
                    dark:border-teal-800 dark:bg-teal-900/30">
            <p class="text-sm font-medium text-teal-600 dark:text-teal-400">
                Members in Trash
            </p>
            <p class="mt-1 text-3xl font-bold text-teal-900 dark:text-teal-100">
                {{ $members->count() }}
            </p>
        </div>

        {{-- Table Container --}}
        <div class="relative overflow-hidden rounded-xl border border-stone-200 bg-stone-50
                    dark:border-stone-700 dark:bg-stone-900/50">
            <div class="p-6">

                <h2 class="mb-4 text-lg font-semibold text-stone-900 dark:text-stone-100">
                    Deleted Members
                </h2>

                @if($members->isEmpty())
                    <div class="flex items-center justify-center rounded-lg border border-dashed
                                border-stone-300 p-12 dark:border-stone-700">
                        <div class="text-center">
                            <h3 class="text-sm font-medium text-stone-600 dark:text-stone-400">
                                Trash is empty
                            </h3>
                            <p class="mt-1 text-sm text-stone-500 dark:text-stone-500">
                                No deleted members found.
                            </p>
                        </div>
                    </div>
                @else
                    <div class="overflow-x-auto rounded-lg border border-stone-200 dark:border-stone-700">
                        <table class="w-full text-left">
                            <thead class="bg-stone-100 border-b border-stone-200
                                         dark:bg-stone-800/50 dark:border-stone-700">
                                <tr>
                                    <th class="px-4 py-3 text-xs font-semibold text-stone-600 dark:text-stone-300">Photo</th>
                                    <th class="px-4 py-3 text-xs font-semibold text-stone-600 dark:text-stone-300">Name</th>
                                    <th class="px-4 py-3 text-xs font-semibold text-stone-600 dark:text-stone-300">Email</th>
                                    <th class="px-4 py-3 text-xs font-semibold text-stone-600 dark:text-stone-300">Plan</th>
                                    <th class="px-4 py-3 text-xs font-semibold text-stone-600 dark:text-stone-300">Deleted At</th>
                                    <th class="px-4 py-3 text-xs font-semibold text-stone-600 dark:text-stone-300 text-right">Actions</th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-stone-200 dark:divide-stone-700">
                                @foreach($members as $member)
                                    <tr class="transition hover:bg-stone-50 dark:hover:bg-stone-700/50">

                                        {{-- Photo --}}
                                        <td class="px-4 py-3 text-sm text-stone-600 dark:text-stone-400">
                                            @if($member->photo)
                                                <img src="{{ asset('storage/' . $member->photo) }}" 
                                                    alt="{{ $member->name }}" 
                                                    class="h-10 w-10 rounded-full object-cover">
                                            @else
                                                <div class="h-10 w-10 rounded-full bg-stone-200 dark:bg-stone-700 flex items-center justify-center text-xs text-stone-500 dark:text-stone-400">
                                                    N/A
                                                </div>
                                            @endif
                                        </td>

                                        {{-- Name --}}
                                        <td class="px-4 py-3 text-sm font-semibold text-stone-900 dark:text-stone-100">
                                            {{ $member->name }}
                                        </td>

                                        {{-- Email --}}
                                        <td class="px-4 py-3 text-sm text-stone-700 dark:text-stone-400">
                                            {{ $member->email }}
                                        </td>

                                        {{-- Plan --}}
                                        <td class="px-4 py-3 text-sm text-teal-700 dark:text-teal-400">
                                            {{ $member->plan_name ?? 'N/A' }}
                                        </td>

                                        {{-- Deleted At --}}
                                        <td class="px-4 py-3 text-sm text-stone-500 dark:text-stone-400">
                                            {{ $member->deleted_at->format('M d, Y') }}
                                            <div class="text-xs">
                                                {{ $member->deleted_at->format('h:i A') }}
                                            </div>
                                        </td>

                                        {{-- Actions --}}
                                        <td class="px-4 py-3">
                                            <div class="flex justify-end gap-2">

                                                {{-- Restore --}}
                                                <form method="POST" action="{{ route('members.restore', $member->id) }}">
                                                    @csrf
                                                    <button type="submit"
                                                        onclick="return confirm('Restore this member?')"
                                                        class="rounded-lg bg-green-600 px-3 py-1.5 text-sm
                                                               font-medium text-white hover:bg-green-700">
                                                        Restore
                                                    </button>
                                                </form>

                                                {{-- Delete Forever --}}
                                                <form method="POST" action="{{ route('members.force-delete', $member->id) }}">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit"
                                                        onclick="return confirm('Permanently delete this member? This cannot be undone!')"
                                                        class="rounded-lg bg-red-600 px-3 py-1.5 text-sm
                                                               font-medium text-white hover:bg-red-700">
                                                        Delete Forever
                                                    </button>
                                                </form>

                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

            </div>
        </div>
    </div>
</x-layouts.app>
