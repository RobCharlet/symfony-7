import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static values = {
        addLabel: String,
        deleteLabel: String,
    }

    connect() {
        this.index = this.element.childElementCount;

        const btn = document.createElement('button');
        btn.setAttribute('class', 'btn btn-secondary');
        btn.innerText = this.addLabelValue || 'Ajouter un élément';
        btn.setAttribute('type', 'button');
        btn.addEventListener('click', this.addElements.bind(this));
        this.element.childNodes.forEach(this.addDeleteButton.bind(this));
        this.element.append(btn);
    }

    /**
     * @param {MouseEvent} e
     */
    addElements(e) {
        e.preventDefault();
        const element = document.createRange().createContextualFragment(
            this.element.dataset['prototype'].replaceAll('__name__', this.index)
        ).firstElementChild;
        this.index++;
        e.currentTarget.insertAdjacentElement('beforebegin', element);
        this.addDeleteButton(element);
    }

    /**
     * @param {HTMLElement} item
     */
    addDeleteButton(item) {
        const btn = document.createElement('button');
        btn.setAttribute('class', 'btn btn-secondary');
        btn.innerText = this.deleteLabelValue || 'Supprimer un élément';
        btn.setAttribute('type', 'button');
        btn.addEventListener('click', e => {
            e.preventDefault();
            item.remove();
        });
        item.append(btn);
    }

}
