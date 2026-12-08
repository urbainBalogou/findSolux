import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/router/app_router.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/theme/theme_mode_controller.dart';
import '../../auth/application/auth_controller.dart';
import '../../auth/domain/auth_session.dart';
import '../../auth/presentation/phone_format.dart';

/// Compte de l'utilisateur, préférences et accès à l'espace garagiste.
class AccountScreen extends ConsumerWidget {
  const AccountScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final session = ref.watch(authControllerProvider).value;
    final themeMode = ref.watch(themeModeProvider);

    return Scaffold(
      appBar: AppBar(title: const Text('Mon compte')),
      body: ListView(
        padding: const EdgeInsets.fromLTRB(16, 4, 16, 28),
        children: [
          _AccountHeader(session: session),
          const SizedBox(height: 24),
          _SectionLabel(session == null ? 'Votre compte' : 'Profil'),
          const SizedBox(height: 8),
          Card(
            margin: EdgeInsets.zero,
            child: Column(
              children: [
                if (session == null)
                  ListTile(
                    leading: const _TileIcon(Icons.login),
                    title: const Text('Se connecter'),
                    subtitle: const Text('Avec votre compte Google'),
                    trailing: const Icon(Icons.chevron_right),
                    onTap: () => context.push(
                      AppRoutes.loginLocation(from: AppRoutes.account),
                    ),
                  )
                else ...[
                  ListTile(
                    leading: const _TileIcon(Icons.person_outline),
                    title: const Text('Informations personnelles'),
                    subtitle: const Text('Nom et compte Google'),
                  ),
                  const Divider(indent: 64),
                  ListTile(
                    leading: const _TileIcon(Icons.phone_outlined),
                    title: const Text('Numéro de téléphone'),
                    subtitle: Text(
                      session.user.phone == null
                          ? 'À renseigner'
                          : formatPhone(session.user.phone!),
                    ),
                    trailing: const Icon(Icons.chevron_right),
                    onTap: () => context.push(AppRoutes.accountPhone),
                  ),
                  const Divider(indent: 64),
                  ListTile(
                    leading: Icon(
                      Icons.logout,
                      color: Theme.of(context).colorScheme.error,
                    ),
                    title: Text(
                      'Se déconnecter',
                      style: TextStyle(
                        color: Theme.of(context).colorScheme.error,
                        fontWeight: FontWeight.w700,
                      ),
                    ),
                    onTap: () =>
                        ref.read(authControllerProvider.notifier).logout(),
                  ),
                ],
              ],
            ),
          ),
          const SizedBox(height: 24),
          const _SectionLabel('Espace professionnel'),
          const SizedBox(height: 8),
          Card(
            margin: EdgeInsets.zero,
            child: Column(
              children: [
                ListTile(
                  leading: const _TileIcon(Icons.storefront_outlined),
                  title: const Text('Espace garagiste'),
                  subtitle: const Text('Inscrire et gérer mon garage'),
                  trailing: const Icon(Icons.chevron_right),
                  onTap: () => context.go(AppRoutes.proHome),
                ),
                if (session != null) ...[
                  const Divider(indent: 64),
                  ListTile(
                    leading: const _TileIcon(
                      Icons.account_balance_wallet_outlined,
                    ),
                    title: const Text('Mon portefeuille'),
                    subtitle: const Text('Solde, recharges et opérations'),
                    trailing: const Icon(Icons.chevron_right),
                    onTap: () => context.push(AppRoutes.wallet),
                  ),
                ],
              ],
            ),
          ),
          const SizedBox(height: 24),
          const _SectionLabel('Préférences'),
          const SizedBox(height: 8),
          Card(
            margin: EdgeInsets.zero,
            child: ListTile(
              leading: const _TileIcon(Icons.brightness_6_outlined),
              title: const Text('Apparence'),
              subtitle: Text(_themeModeLabel(themeMode)),
              trailing: const Icon(Icons.chevron_right),
              onTap: () => _chooseThemeMode(context, ref, themeMode),
            ),
          ),
        ],
      ),
    );
  }

  Future<void> _chooseThemeMode(
    BuildContext context,
    WidgetRef ref,
    ThemeMode current,
  ) async {
    final selected = await showModalBottomSheet<ThemeMode>(
      context: context,
      builder: (context) => _ThemeModeSheet(current: current),
    );
    if (selected != null) {
      await ref.read(themeModeProvider.notifier).setMode(selected);
    }
  }
}

class _AccountHeader extends StatelessWidget {
  const _AccountHeader({required this.session});

  final AuthSession? session;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(18),
      decoration: BoxDecoration(
        gradient: const LinearGradient(
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
          colors: [AppTheme.deepNavy, Color(0xFF103B88)],
        ),
        borderRadius: BorderRadius.circular(24),
        boxShadow: [
          BoxShadow(
            color: AppTheme.deepNavy.withValues(alpha: 0.2),
            blurRadius: 20,
            offset: const Offset(0, 8),
          ),
        ],
      ),
      child: Row(
        children: [
          Container(
            width: 66,
            height: 66,
            padding: const EdgeInsets.all(3),
            decoration: BoxDecoration(
              color: AppTheme.gold,
              borderRadius: BorderRadius.circular(20),
            ),
            child: ClipRRect(
              borderRadius: BorderRadius.circular(17),
              child: Image.asset(
                'assets/images/logo-findsolux.jpeg',
                fit: BoxFit.cover,
              ),
            ),
          ),
          const SizedBox(width: 16),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  session?.user.name ?? 'Bienvenue sur MecaDispo',
                  style: Theme.of(
                    context,
                  ).textTheme.titleLarge?.copyWith(color: Colors.white),
                ),
                const SizedBox(height: 5),
                Text(
                  session?.user.email ??
                      'Trouvez les bons professionnels près de vous.',
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                  style: Theme.of(context).textTheme.bodyMedium?.copyWith(
                    color: Colors.white.withValues(alpha: 0.78),
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class _TileIcon extends StatelessWidget {
  const _TileIcon(this.icon);

  final IconData icon;

  @override
  Widget build(BuildContext context) {
    final colors = Theme.of(context).colorScheme;
    return Container(
      width: 40,
      height: 40,
      decoration: BoxDecoration(
        color: colors.primaryContainer,
        borderRadius: BorderRadius.circular(12),
      ),
      child: Icon(icon, color: colors.onPrimaryContainer, size: 21),
    );
  }
}

class _SectionLabel extends StatelessWidget {
  const _SectionLabel(this.label);

  final String label;

  @override
  Widget build(BuildContext context) {
    return Text(
      label.toUpperCase(),
      style: Theme.of(context).textTheme.labelMedium?.copyWith(
        color: Theme.of(context).colorScheme.onSurfaceVariant,
        fontWeight: FontWeight.w800,
        letterSpacing: 0.8,
      ),
    );
  }
}

class _ThemeModeSheet extends StatelessWidget {
  const _ThemeModeSheet({required this.current});

  final ThemeMode current;

  @override
  Widget build(BuildContext context) {
    return SafeArea(
      child: SingleChildScrollView(
        padding: const EdgeInsets.fromLTRB(16, 0, 16, 20),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Padding(
              padding: const EdgeInsets.fromLTRB(8, 4, 8, 14),
              child: Text(
                'Choisir l’apparence',
                style: Theme.of(context).textTheme.titleLarge,
              ),
            ),
            for (final mode in ThemeMode.values)
              ListTile(
                leading: Icon(_themeModeIcon(mode)),
                title: Text(_themeModeLabel(mode)),
                subtitle: mode == ThemeMode.system
                    ? const Text('Suit le réglage de votre téléphone')
                    : null,
                trailing: mode == current
                    ? Icon(
                        Icons.check_circle,
                        color: Theme.of(context).colorScheme.primary,
                      )
                    : null,
                selected: mode == current,
                onTap: () => Navigator.pop(context, mode),
              ),
          ],
        ),
      ),
    );
  }
}

String _themeModeLabel(ThemeMode mode) => switch (mode) {
  ThemeMode.system => 'Selon le système',
  ThemeMode.light => 'Mode clair',
  ThemeMode.dark => 'Mode sombre',
};

IconData _themeModeIcon(ThemeMode mode) => switch (mode) {
  ThemeMode.system => Icons.brightness_auto_outlined,
  ThemeMode.light => Icons.light_mode_outlined,
  ThemeMode.dark => Icons.dark_mode_outlined,
};
