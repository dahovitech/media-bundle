# Documentation DahoviTech Media Bundle

Bienvenue dans la documentation complète du DahoviTech Media Bundle pour Symfony 7.

## Table des matières

### 🚀 Pour commencer
- [Installation](installation/index.md) - Installation et configuration initiale
- [Configuration](configuration/index.md) - Configuration avancée du bundle
- [Démarrage rapide](usage/quickstart.md) - Premiers pas avec le bundle

### 📚 Guide d'utilisation
- [Upload de fichiers](usage/file-upload.md) - Gestion des uploads
- [Transformation d'images](usage/image-transformation.md) - Redimensionnement et optimisation
- [Stockage](usage/storage.md) - Configuration des providers de stockage
- [Sécurité](usage/security.md) - Bonnes pratiques de sécurité
- [Interface d'administration](usage/admin-interface.md) - Utilisation de l'interface
- [Intégration TinyMCE](usage/tinymce-integration.md) - Intégration avec des éditeurs

### 🔌 API et intégrations
- [API REST](api/rest-api.md) - Documentation complète de l'API
- [Endpoints](api/endpoints.md) - Liste détaillée des endpoints
- [Authentification](api/authentication.md) - Sécurisation de l'API
- [Réponses](api/responses.md) - Format des réponses API

### 💡 Exemples pratiques
- [Exemples de base](examples/basic-usage.md) - Cas d'utilisation simples
- [Intégrations avancées](examples/advanced-integrations.md) - Intégrations complexes
- [Cas d'utilisation métier](examples/business-cases.md) - Exemples concrets

### ⚙️ Configuration avancée
- [Providers de stockage](configuration/storage-providers.md) - AWS S3, Google Cloud, etc.
- [Transformation d'images](configuration/image-processing.md) - Configuration avancée
- [Performance](configuration/performance.md) - Optimisation et cache
- [Sécurité avancée](configuration/advanced-security.md) - Configuration de sécurité

### 🔧 Dépannage
- [FAQ](troubleshooting/faq.md) - Questions fréquentes
- [Problèmes courants](troubleshooting/common-issues.md) - Solutions aux problèmes
- [Débogage](troubleshooting/debugging.md) - Outils de débogage

### 🤝 Contribution
- [Guide de contribution](../CONTRIBUTING.md) - Comment contribuer au projet
- [Standards de code](troubleshooting/coding-standards.md) - Conventions utilisées
- [Tests](troubleshooting/testing.md) - Comment écrire et exécuter les tests

## Fonctionnalités principales

### 📁 Gestion de fichiers
- **Upload moderne** avec interface drag & drop (FilePond)
- **Validation avancée** : types MIME, taille, contenu
- **Métadonnées automatiques** : dimensions, EXIF, etc.
- **Support multi-formats** : images, documents, PDF

### 🖼️ Transformation d'images
- **Thumbnails automatiques** avec LiipImagineBundle
- **Formats configurables** : thumbnail, medium, large
- **Cache optimisé** pour les performances
- **Filtres personnalisables**

### ☁️ Stockage flexible
- **Multi-providers** : local, AWS S3, Google Cloud Storage
- **Abstraction Flysystem** pour la portabilité
- **Support CDN** pour l'optimisation
- **Noms de fichiers sécurisés**

### 🔒 Sécurité
- **Validation stricte** des types MIME
- **Scan antivirus** optionnel (ClamAV)
- **Contrôle d'accès** public/privé
- **Noms de fichiers sécurisés**

### 🌐 API REST
- **API Platform** intégrée
- **CRUD complet** automatisé
- **Recherche et filtrage** avancés
- **Pagination** optimisée

### 🎨 Interface utilisateur
- **Administration moderne** avec Bootstrap 5
- **Galerie interactive** d'images
- **Statistiques détaillées**
- **Responsive design**

## Prérequis système

### Versions minimales
- **PHP** : 8.2 ou supérieur
- **Symfony** : 7.0 ou supérieur
- **Extensions PHP** : gd ou imagick, fileinfo, zip

### Extensions recommandées
- **imagick** : pour un meilleur traitement d'images
- **zip** : pour la compression de fichiers
- **clamav** : pour le scan antivirus (optionnel)

### Dépendances
- `symfony/framework-bundle` : ^7.0
- `doctrine/orm` : ^3.0
- `vich/uploader-bundle` : ^2.3
- `oneup/flysystem-bundle` : ^4.12
- `liip/imagine-bundle` : ^2.12
- `api-platform/core` : ^4.0
- `intervention/image` : ^3.0

## Support et communauté

### Aide et support
- **GitHub Issues** : [github.com/dahovitech/media-bundle/issues](https://github.com/dahovitech/media-bundle/issues)
- **Discussions** : [github.com/dahovitech/media-bundle/discussions](https://github.com/dahovitech/media-bundle/discussions)
- **Documentation** : Ce site

### Contribution
- **Pull Requests** : Contributions bienvenues
- **Bug Reports** : Signalement de bugs
- **Feature Requests** : Suggestions d'améliorations

### Licence
Ce bundle est sous licence MIT. Voir le fichier [LICENSE](../LICENSE) pour plus de détails.

---

## Navigation rapide

| Section | Description |
|---------|-------------|
| [Installation](installation/index.md) | Installer et configurer le bundle |
| [Configuration](configuration/index.md) | Configurer selon vos besoins |
| [API REST](api/rest-api.md) | Utiliser l'API REST |
| [Exemples](examples/basic-usage.md) | Voir des exemples concrets |
| [FAQ](troubleshooting/faq.md) | Réponses aux questions courantes |

---

**Prochaine étape recommandée** : [Installation du bundle](installation/index.md)
