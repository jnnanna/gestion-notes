<x-guest-layout>
    <form method="POST" action="{{ route('login') }}" class="flex flex-col gap-4">
        @csrf

        <x-auth-session-status class="mb-2" :status="session('status')" />

        <label class="text-sm font-medium">Adresse e‑mail</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" placeholder="votre@exemple.com" class="w-full h-12 rounded-lg border border-[#cfd7e7] dark:border-gray-600 bg-[#f8f9fc] dark:bg-gray-800 px-4 focus:outline-none" required autofocus />
        @error('email')<p class="text-red-600 text-sm">{{ $message }}</p>@enderror

        <label class="text-sm font-medium">Mot de passe</label>
        <div class="relative">
            <input id="password" name="password" type="password" placeholder="••••••••" class="w-full h-12 rounded-lg border border-[#cfd7e7] dark:border-gray-600 bg-[#f8f9fc] dark:bg-gray-800 px-4 pr-12 focus:outline-none" required />
            <button type="button" class="absolute right-2 top-1/2 -translate-y-1/2 text-sm text-[#4c669a]">Afficher</button>
        </div>
        @error('password')<p class="text-red-600 text-sm">{{ $message }}</p>@enderror

        <div class="flex items-center justify-between text-sm">
            <label class="flex items-center gap-2">
                <input id="remember_me" name="remember" type="checkbox" class="w-4 h-4" /> <span>Se souvenir de moi</span>
            </label>
            <a href="{{ route('password.request') }}" class="text-primary font-medium">Mot de passe oublié?</a>
        </div>

        <button type="submit" class="mt-2 w-full h-12 rounded-lg bg-primary text-white font-bold">Se connecter</button>

        <div class="pt-3 text-center text-sm text-[#4c669a]">
            Pas de compte ? <a href="{{ route('register') }}" class="text-primary font-medium">S'inscrire</a>
        </div>
    </form>
</x-guest-layout>
