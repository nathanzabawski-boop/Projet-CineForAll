// Réservation : compteurs de places, récapitulatif et total en direct
const form = document.querySelector('[data-reservation]');
if (form) {
  const dispo = Number(form.dataset.dispo);                    // places restantes dans la salle pour cette séance
  const max = Math.min(Number(form.dataset.max), dispo);       // plafond par commande
  const tarifs = [...form.querySelectorAll('[data-tarif]')];
  const lignes = form.querySelector('[data-lignes]');
  const total = form.querySelector('[data-total]');
  const valider = form.querySelector('[data-valider]');
  const euros = (n) => n.toFixed(2).replace('.', ',') + ' €';
  const quantite = () => tarifs.reduce((s, t) => s + Number(t.querySelector('input').value), 0);

  const maj = () => {
    let somme = 0;
    lignes.replaceChildren();
    tarifs.forEach((t) => {
      const q = Number(t.querySelector('input').value);
      const prix = Number(t.dataset.prix);
      t.querySelector('output').textContent = q;
      if (q > 0) {
        somme += q * prix;
        const ligne = document.createElement('div');
        ligne.className = 'recap-ligne';
        const nom = document.createElement('span'); nom.textContent = q + ' × ' + t.dataset.nom;
        const montant = document.createElement('b'); montant.textContent = euros(q * prix);
        ligne.append(nom, montant);
        lignes.append(ligne);
      }
    });
    if (somme === 0) { const p = document.createElement('p'); p.className = 'gris'; p.textContent = 'Aucune place sélectionnée.'; lignes.append(p); }
    total.textContent = euros(somme);
    valider.disabled = quantite() === 0;
  };

  tarifs.forEach((t) => {
    const champ = t.querySelector('input');
    t.querySelector('.plus').addEventListener('click', () => { if (quantite() < max) { champ.value = Number(champ.value) + 1; maj(); } });
    t.querySelector('.moins').addEventListener('click', () => { if (Number(champ.value) > 0) { champ.value = Number(champ.value) - 1; maj(); } });
  });
  maj();
}
