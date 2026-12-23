<?php
declare(strict_types=1);

namespace App\Support;

/**
 * Catalogue des émoticônes proposées pour illustrer une carte.
 * Chaque ligne : l'émoticône suivie de mots-clés (recherche).
 */
final class Emoji
{
    private const DATA = [
        'Visages' => "😀 sourire content joie\n😃 heureux sourire\n😄 rire joyeux\n😁 grand sourire\n😆 rire\n😅 soulagé sueur\n🤣 mort de rire\n😂 larmes de joie rire\n🙂 sourire léger\n😉 clin d'oeil\n😊 content timide\n😇 ange innocent\n🥰 amour adorable\n😍 yeux coeur adoré\n🤩 star étoiles enthousiaste\n😘 bisou\n😋 miam délicieux\n😛 langue\n😜 clin d'oeil langue\n🤪 fou délire\n🤔 réflexion question penser\n🤨 sceptique\n😐 neutre\n😶 silence\n🙄 yeux au ciel\n😏 malin\n😬 gêné grimace\n😌 soulagé calme\n😴 sommeil dormir\n🤤 bave\n😷 masque malade\n🤒 fièvre malade\n🤕 blessé\n🤢 nausée\n🥵 chaud\n🥶 froid\n🥳 fête célébration\n😎 cool lunettes\n🤓 intello lunettes\n😕 confus\n😟 inquiet\n😮 surpris\n😲 choqué\n😳 gêné rougir\n🥺 supplier\n😢 triste larme\n😭 pleurer\n😱 peur cri\n😖 frustré\n😞 déçu\n😓 sueur froide\n😩 fatigué\n😠 en colère\n😡 furieux\n🤬 insultes\n😈 diable\n💀 tête de mort\n💩 caca\n🤡 clown\n👻 fantôme\n👽 extraterrestre alien\n🤖 robot",
        'Gestes' => "👍 pouce bien ok valider\n👎 pouce bas refuser\n👌 parfait ok\n✌️ victoire paix\n🤞 doigts croisés chance\n🤟 rock\n🤘 rock metal\n👈 gauche\n👉 droite\n👆 haut\n👇 bas\n☝️ index un\n✋ main stop\n🖐️ main ouverte\n👋 salut bonjour\n🤝 poignée de main accord\n🙏 merci prière\n👏 applaudir bravo\n🙌 hourra célébrer\n💪 force muscle\n✍️ écrire\n🤳 selfie\n👀 yeux regarder\n🧠 cerveau idée\n👤 personne utilisateur\n👥 équipe groupe\n🧑‍💻 développeur informaticien\n🧑‍🏫 enseignant professeur\n🧑‍🎓 élève étudiant\n🧑‍🔧 mécanicien technicien\n🧑‍🍳 cuisinier\n🧑‍⚕️ médecin santé",
        'Coeurs et symboles' => "❤️ coeur amour\n🧡 coeur orange\n💛 coeur jaune\n💚 coeur vert\n💙 coeur bleu\n💜 coeur violet\n🖤 coeur noir\n💔 coeur brisé\n💯 cent parfait\n💥 explosion\n💫 étourdi\n💬 bulle message commentaire\n💭 pensée\n✅ valider terminé fait\n❌ croix refuser annuler\n❗ attention important\n❓ question\n⚠️ avertissement attention\n🚫 interdit\n⛔ stop interdit\n🔔 cloche notification\n🔕 silence\n⭐ étoile favori\n🌟 étoile brillante\n✨ étincelles nouveau\n🔥 feu urgent chaud\n⚡ éclair rapide\n🎯 cible objectif\n🏁 arrivée fin\n🚩 drapeau\n🔴 rouge\n🟠 orange\n🟡 jaune\n🟢 vert\n🔵 bleu\n🟣 violet\n⚫ noir\n⚪ blanc\n➕ plus ajouter\n➖ moins\n🔄 actualiser répéter\n♻️ recyclage\n🔒 verrou sécurité\n🔓 déverrouillé\n🔑 clé",
        'Travail et bureau' => "💼 mallette travail\n📁 dossier\n📂 dossier ouvert\n🗂️ classeur\n📋 presse-papier liste\n📌 épingle\n📍 position lieu\n📎 trombone pièce jointe\n📝 note mémo écrire\n📄 document page\n📑 documents\n📊 graphique statistiques\n📈 courbe hausse croissance\n📉 baisse\n📅 calendrier date\n🗓️ planning agenda\n⏰ réveil alarme heure\n⏳ sablier attente\n⌛ sablier temps\n🕐 horloge heure\n📧 email courrier\n✉️ enveloppe lettre\n📨 message reçu\n📞 téléphone appel\n📱 mobile smartphone\n☎️ téléphone fixe\n💻 ordinateur portable\n🖥️ ordinateur bureau\n⌨️ clavier\n🖨️ imprimante\n💾 disquette enregistrer\n📷 photo appareil\n🎥 vidéo caméra\n🎤 micro\n🎧 casque audio\n📢 annonce haut-parleur\n📣 mégaphone communication\n🔍 loupe recherche\n🔎 recherche zoom\n💡 idée ampoule\n🔧 clé outil réparation\n🔨 marteau\n🛠️ outils maintenance\n⚙️ engrenage paramètres\n🧰 boîte à outils\n📦 colis paquet\n🏷️ étiquette\n💰 argent sac\n💶 euro argent\n💳 carte bancaire paiement\n🧾 facture reçu\n🏆 trophée victoire\n🥇 médaille or premier\n🎖️ médaille\n📚 livres bibliothèque\n📖 livre ouvert\n🎓 diplôme éducation\n🏫 école\n✏️ crayon\n🖊️ stylo\n🖍️ crayon de couleur\n📐 règle équerre\n✂️ ciseaux",
        'Lieux et transport' => "🏠 maison\n🏢 immeuble bureau\n🏭 usine\n🏥 hôpital\n🏦 banque\n🏛️ bâtiment public\n⛪ église\n🏪 magasin\n🏨 hôtel\n🏕️ camping\n🏖️ plage\n🏝️ île\n🏔️ montagne\n🌍 monde terre\n🗺️ carte plan\n🧭 boussole\n🚗 voiture\n🚕 taxi\n🚌 bus\n🚎 trolleybus\n🚑 ambulance\n🚒 pompiers\n🚓 police\n🚚 camion livraison\n🚲 vélo\n🛵 scooter\n🚆 train\n🚇 métro\n✈️ avion voyage\n🚀 fusée lancement\n🚢 bateau\n⛵ voilier\n⛽ carburant\n🚦 feu tricolore\n🚧 travaux chantier",
        'Nature et météo' => "☀️ soleil\n🌤️ éclaircie\n⛅ nuageux\n☁️ nuage\n🌧️ pluie\n⛈️ orage\n❄️ neige flocon\n☃️ bonhomme de neige\n🌈 arc-en-ciel\n🌙 lune nuit\n⭐ étoile\n🌊 vague mer\n💧 goutte eau\n🌱 pousse plante\n🌿 herbe feuille\n🌳 arbre\n🌲 sapin\n🌴 palmier\n🌵 cactus\n🌸 fleur cerisier\n🌹 rose\n🌻 tournesol\n🌷 tulipe\n🍀 trèfle chance\n🍂 feuille automne\n🐶 chien\n🐱 chat\n🐭 souris\n🐰 lapin\n🦊 renard\n🐻 ours\n🐼 panda\n🦁 lion\n🐯 tigre\n🐴 cheval\n🦄 licorne\n🐮 vache\n🐷 cochon\n🐸 grenouille\n🐵 singe\n🐔 poule\n🐧 manchot pingouin\n🐦 oiseau\n🦆 canard\n🦉 hibou\n🐝 abeille\n🦋 papillon\n🐢 tortue\n🐍 serpent\n🐙 pieuvre\n🐠 poisson\n🐬 dauphin\n🐳 baleine",
        'Nourriture' => "🍎 pomme\n🍏 pomme verte\n🍐 poire\n🍊 orange mandarine\n🍋 citron\n🍌 banane\n🍉 pastèque\n🍇 raisin\n🍓 fraise\n🍒 cerise\n🍑 pêche\n🥝 kiwi\n🍅 tomate\n🥑 avocat\n🥕 carotte\n🌽 maïs\n🥦 brocoli\n🍞 pain\n🥐 croissant\n🥖 baguette\n🧀 fromage\n🍳 oeuf poêle\n🥞 crêpes\n🍔 hamburger\n🍟 frites\n🍕 pizza\n🌭 hot dog\n🥪 sandwich\n🌮 tacos\n🍝 pâtes spaghetti\n🍜 nouilles\n🍣 sushi\n🍰 gâteau\n🎂 anniversaire gâteau\n🍫 chocolat\n🍪 biscuit\n🍩 donut\n🍦 glace\n🍿 pop-corn\n☕ café\n🍵 thé\n🥤 boisson\n🍺 bière\n🍷 vin\n🍾 champagne\n🥂 trinquer",
        'Activités' => "⚽ football\n🏀 basket\n🏈 football américain\n🎾 tennis\n🏐 volley\n🏓 ping-pong\n🏸 badminton\n🥊 boxe\n⛳ golf\n🏊 natation\n🚴 cyclisme\n🏃 course\n🧘 yoga détente\n🎮 jeu vidéo\n🕹️ manette\n🎲 dé jeu\n🧩 puzzle\n♟️ échecs\n🎨 peinture art\n🎭 théâtre\n🎬 cinéma clap\n🎵 musique note\n🎶 musique\n🎸 guitare\n🎹 piano\n🥁 batterie\n🎺 trompette\n🎻 violon\n🎉 fête célébration\n🎊 confettis\n🎈 ballon\n🎁 cadeau\n🎄 noël sapin\n🎃 halloween citrouille\n🎓 remise de diplômes\n🎫 ticket billet\n🎪 cirque\n🧪 expérience science\n🔬 microscope\n🔭 télescope\n🧬 adn\n💊 médicament\n🩺 stéthoscope\n🩹 pansement",
    ];

    /** @return array<int, array{name:string, items:array<int, array{e:string, k:string}>}> */
    public static function catalog(): array
    {
        $catalog = [];
        foreach (self::DATA as $name => $block) {
            $items = [];
            foreach (explode("\n", $block) as $line) {
                [$emoji, $keywords] = array_pad(explode(' ', $line, 2), 2, '');
                $items[] = ['e' => $emoji, 'k' => $keywords];
            }
            $catalog[] = ['name' => $name, 'items' => $items];
        }
        return $catalog;
    }

    public static function isValid(string $emoji): bool
    {
        foreach (self::catalog() as $group) {
            foreach ($group['items'] as $item) {
                if ($item['e'] === $emoji) {
                    return true;
                }
            }
        }
        return false;
    }

    /** Valeur normalisée : null si vide, exception de validation si hors catalogue. */
    public static function normalize(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (!is_string($value) || !self::isValid($value)) {
            throw \App\Core\HttpException::unprocessable('Données invalides.', ['emoji' => 'Cette émoticône n\'est pas disponible.']);
        }
        return $value;
    }
}
