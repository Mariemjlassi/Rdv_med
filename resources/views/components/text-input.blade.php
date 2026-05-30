@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'border-gray-300 focus:border-indigo-500 focus:ring-[#D6E7EF] focus:border-[#0891B2] rounded-md shadow-sm']) }}>
